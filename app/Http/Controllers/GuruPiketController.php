<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AbsensiLog;
use App\Models\AuditLog;
use App\Models\Jadwal;
use App\Models\JadwalPengganti;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GuruPiketController extends Controller
{
    // Dashboard Guru Piket: tampilkan jadwal dan ringkasan presensi sesuai filter.
    public function dashboard(Request $request): View
    {
        $hariArr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hariDefault = $hariArr[now()->dayOfWeek];

        // Jika hari Minggu (libur sekolah), arahkan ke jadwal 'Senin' agar data sekolah selalu muncul untuk uji coba
        $selectedHari = request('hari', $hariDefault === 'Minggu' ? 'Senin' : $hariDefault);
        $selectedTanggal = request('tanggal', now()->toDateString());

        try {
            $carbonTanggal = Carbon::parse($selectedTanggal);
        } catch (\Exception $e) {
            $carbonTanggal = now();
            $selectedTanggal = now()->toDateString();
        }

        $tanggalFormatted = $carbonTanggal->locale('id')->isoFormat('dddd, D MMMM Y');
        $search = $request->input('q');

        // Total metrik kehadiran seluruh sekolah pada tanggal terpilih
        $baseAbsensi = Absensi::where('tanggal', $selectedTanggal);
        $totalHadir = (clone $baseAbsensi)->whereIn('status', ['Hadir', 'Dispen'])->count();
        $totalSakit = (clone $baseAbsensi)->where('status', 'Sakit')->count();
        $totalIzin = (clone $baseAbsensi)->where('status', 'Izin')->count();
        $totalAlpha = (clone $baseAbsensi)->where('status', 'Alpha')->count();

        // Ambil semua jadwal untuk hari terpilih
        $jadwalQuery = Jadwal::with(['kelas.waliKelas', 'guru', 'mataPelajaran', 'jamPelajaran'])
            ->where('hari', $selectedHari)
            ->whereHas('kelas', fn ($q) => $q->where('status', 'aktif'))
            ->withExists(['absensi as sudah_diabsen' => fn ($q) => $q->where('tanggal', $selectedTanggal)]);

        if ($search) {
            $jadwalQuery->where(function ($q) use ($search) {
                $q->whereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$search}%"))
                    ->orWhereHas('guru', fn ($g) => $g->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('mataPelajaran', fn ($m) => $m->where('nama_mapel', 'like', "%{$search}%"));
            });
        }

        $jadwalList = $jadwalQuery->orderBy('jam_ke')->get();

        // Hitung berapa jadwal/kelas yang belum diabsen
        $belumDiabsenCount = $jadwalList->where('sudah_diabsen', false)->count();

        // Cek guru pengganti untuk tanggal ini
        $penggantiMap = JadwalPengganti::with('guruPengganti')
            ->where('tanggal', $selectedTanggal)
            ->get()
            ->keyBy('jadwal_id');

        foreach ($jadwalList as $item) {
            if ($penggantiMap->has($item->id)) {
                $item->guru_pengganti = $penggantiMap->get($item->id)->guruPengganti;
            }
        }

        return view('piket.dashboard', compact(
            'jadwalList',
            'selectedTanggal',
            'tanggalFormatted',
            'search',
            'totalHadir',
            'totalSakit',
            'totalIzin',
            'totalAlpha',
            'belumDiabsenCount'
        ));
    }

    // Lembar presensi: tampilkan murid dan absensi untuk satu jadwal serta tanggal.
    public function presensi(Request $request, Jadwal $jadwal): View
    {
        $selectedTanggal = $request->input('tanggal', now()->toDateString());

        try {
            $carbonTanggal = Carbon::parse($selectedTanggal);
        } catch (\Exception $e) {
            $carbonTanggal = now();
            $selectedTanggal = now()->toDateString();
        }

        $jadwal->load([
            'kelas.muridAktif' => fn ($query) => $query->orderBy('nomor_absen'),
            'mataPelajaran',
            'jamPelajaran',
            'guru',
        ]);

        $absensi = $jadwal->absensi()
            ->with(['pencatat', 'logs.pengubah'])
            ->where('tanggal', $selectedTanggal)
            ->get()
            ->keyBy('murid_id');

        $sudahDiabsenSebelumnya = $absensi->isNotEmpty();
        $tanggalFormatted = $carbonTanggal->locale('id')->isoFormat('dddd, D MMMM Y');

        return view('piket.presensi', compact(
            'jadwal',
            'absensi',
            'selectedTanggal',
            'tanggalFormatted',
            'sudahDiabsenSebelumnya'
        ));
    }

    // Simpan atau koreksi presensi, lalu catat perubahan status ke log.
    public function simpanPresensi(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:Hadir,Sakit,Izin,Dispen,Alpha'],
        ]);

        $tanggal = $data['tanggal'];
        $muridMap = $jadwal->kelas->muridAktif()->pluck('nama', 'id');
        $koreksiList = [];
        $jumlahBaru = 0;

        // Simpan semua absensi dan log dalam satu transaksi agar datanya konsisten.
        DB::transaction(function () use ($jadwal, $tanggal, $data, $muridMap, &$koreksiList, &$jumlahBaru): void {
            foreach ($muridMap as $muridId => $namaMurid) {
                if (! array_key_exists($muridId, $data['status'])) {
                    continue;
                }

                $newStatus = $data['status'][$muridId];

                $existing = Absensi::where('murid_id', $muridId)
                    ->where('jadwal_id', $jadwal->id)
                    ->where('tanggal', $tanggal)
                    ->first();

                if ($existing) {
                    if ($existing->status !== $newStatus) {
                        AbsensiLog::create([
                            'absensi_id' => $existing->id,
                            'status_lama' => $existing->status,
                            'status_baru' => $newStatus,
                            'catatan_lama' => $existing->catatan,
                            'catatan_baru' => $existing->catatan,
                            'diubah_oleh' => auth()->id(),
                            'created_at' => now(),
                        ]);

                        $koreksiList[] = [
                            'murid' => $namaMurid,
                            'dari' => $existing->status,
                            'menjadi' => $newStatus,
                        ];

                        $existing->update([
                            'status' => $newStatus,
                        ]);
                    }
                } else {
                    Absensi::create([
                        'murid_id' => $muridId,
                        'jadwal_id' => $jadwal->id,
                        'tanggal' => $tanggal,
                        'status' => $newStatus,
                        'dicatat_oleh' => auth()->id(),
                    ]);
                    $jumlahBaru++;
                }
            }
        });

        $jadwal->loadMissing(['kelas', 'mataPelajaran']);

        if ($koreksiList !== []) {
            AuditLog::catat(
                'absensi',
                'koreksi',
                'Mengoreksi presensi kelas '.$jadwal->kelas->nama_kelas.' ('.$jadwal->mataPelajaran?->nama_mapel.') tanggal '.$tanggal.' ('.count($koreksiList).' murid)',
                $jadwal,
                null,
                ['tanggal' => $tanggal, 'koreksi' => $koreksiList],
            );
        } elseif ($jumlahBaru > 0) {
            AuditLog::catat(
                'absensi',
                'simpan',
                'Menyimpan presensi kelas '.$jadwal->kelas->nama_kelas.' ('.$jadwal->mataPelajaran?->nama_mapel.') tanggal '.$tanggal.' oleh Guru Piket',
                $jadwal,
            );
        }

        return redirect()->route('piket.dashboard', ['tanggal' => $tanggal])
            ->with('success', "Presensi kelas {$jadwal->kelas->nama_kelas} berhasil disimpan oleh Guru Piket.");
    }

    // Detail kelas: kelompokkan absensi per status dan tampilkan jadwal kelas.
    public function kelasDetail(Request $request, Kelas $kelas): View
    {
        $selectedTanggal = request('tanggal', now()->toDateString());

        try {
            $carbonTanggal = Carbon::parse($selectedTanggal);
        } catch (\Exception $e) {
            $carbonTanggal = now();
            $selectedTanggal = now()->toDateString();
        }

        $tanggalFormatted = $carbonTanggal->locale('id')->isoFormat('dddd, D MMMM Y');

        $kelas->load(['waliKelas', 'muridAktif']);

        // Cari absensi murid di kelas ini pada tanggal terpilih
        $absensiRecords = Absensi::with('murid')
            ->where('tanggal', $selectedTanggal)
            ->whereHas('murid', fn ($q) => $q->where('kelas_id', $kelas->id))
            ->get();

        $daftarSakit = $absensiRecords->where('status', 'Sakit')->values();
        $daftarIzin = $absensiRecords->where('status', 'Izin')->values();
        $daftarDispen = $absensiRecords->where('status', 'Dispen')->values();
        $daftarAlpha = $absensiRecords->where('status', 'Alpha')->values();

        $totalKetidakhadiran = $daftarSakit->count() + $daftarIzin->count() + $daftarAlpha->count();
        $presensiLengkap = $absensiRecords->count() >= $kelas->muridAktif->count() && $kelas->muridAktif->count() > 0;

        $hariArr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $namaHari = $hariArr[$carbonTanggal->dayOfWeek];
        $jadwalHariIni = Jadwal::with(['mataPelajaran', 'jamPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('hari', $namaHari === 'Minggu' ? 'Senin' : $namaHari)
            ->orderBy('jam_ke')
            ->get();

        return view('piket.kelas-detail', compact(
            'kelas',
            'selectedTanggal',
            'tanggalFormatted',
            'daftarSakit',
            'daftarIzin',
            'daftarDispen',
            'daftarAlpha',
            'totalKetidakhadiran',
            'presensiLengkap',
            'jadwalHariIni'
        ));
    }

    // Riwayat murid: cari murid, terapkan filter, dan siapkan rekap kehadiran.
    public function riwayatMurid(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'murid_id' => ['nullable', 'integer', 'exists:murid,id'],
            'status' => ['nullable', 'in:Hadir,Sakit,Izin,Dispen,Alpha'],
        ]);

        $search = trim($filters['q'] ?? '');
        $kelasId = $filters['kelas_id'] ?? null;
        $status = $filters['status'] ?? '';
        $tahunAjaranList = TahunAjaran::query()
            ->orderByDesc('tanggal_mulai')
            ->get();

        if (array_key_exists('tahun_ajaran_id', $filters)) {
            $selectedTahunAjaran = $filters['tahun_ajaran_id'] === null
                ? null
                : $tahunAjaranList->firstWhere('id', (int) $filters['tahun_ajaran_id']);
        } else {
            $selectedTahunAjaran = $tahunAjaranList->firstWhere('aktif', true)
                ?? $tahunAjaranList->first();
        }

        // Bentuk daftar murid dari filter pencarian dan kelas yang dipilih.
        $muridQuery = Murid::query()->with('kelas.waliKelas');

        if ($search !== '') {
            $muridQuery->where(function (Builder $query) use ($search): void {
                $query->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        if ($kelasId) {
            $muridQuery->where(function (Builder $query) use ($kelasId): void {
                $query->where('kelas_id', $kelasId)
                    ->orWhereHas('absensi.jadwal', fn (Builder $jadwalQuery) => $jadwalQuery->where('kelas_id', $kelasId));
            });
        }

        $muridList = $muridQuery->orderBy('nama')->paginate(20)->withQueryString();

        $selectedStudent = isset($filters['murid_id'])
            ? Murid::query()->with('kelas.waliKelas')->find($filters['murid_id'])
            : null;

        $summaryCounts = [
            'Hadir' => 0,
            'Sakit' => 0,
            'Izin' => 0,
            'Dispen' => 0,
            'Alpha' => 0,
        ];
        $riwayat = null;
        $totalPertemuan = 0;
        $persentaseKehadiran = 0.0;

        if ($selectedStudent) {
            // Batasi rekap dan riwayat pada murid, tahun ajaran, serta kelas pilihan.
            $baseQuery = Absensi::query()
                ->where('murid_id', $selectedStudent->id)
                ->when($selectedTahunAjaran, function (Builder $query) use ($selectedTahunAjaran): void {
                    $query->whereBetween('tanggal', [
                        $selectedTahunAjaran->tanggal_mulai->toDateString(),
                        $selectedTahunAjaran->tanggal_selesai->toDateString(),
                    ])->whereHas('jadwal', fn (Builder $jadwalQuery) => $jadwalQuery
                        ->where('tahun_ajaran_id', $selectedTahunAjaran->id));
                })
                ->when($kelasId, fn (Builder $query) => $query->whereHas('jadwal', fn (Builder $jadwalQuery) => $jadwalQuery
                    ->where('kelas_id', $kelasId)));

            $groupedCounts = (clone $baseQuery)
                ->selectRaw('status, COUNT(*) as jumlah')
                ->groupBy('status')
                ->pluck('jumlah', 'status');
            $summaryCounts = [
                'Hadir' => (int) $groupedCounts->get('Hadir', 0),
                'Sakit' => (int) $groupedCounts->get('Sakit', 0),
                'Izin' => (int) $groupedCounts->get('Izin', 0),
                'Dispen' => (int) $groupedCounts->get('Dispen', 0),
                'Alpha' => (int) $groupedCounts->get('Alpha', 0),
            ];
            // Hadir dan Dispen dihitung sebagai hadir dalam persentase kehadiran.
            $totalPertemuan = array_sum($summaryCounts);
            $persentaseKehadiran = $totalPertemuan > 0
                ? round((($summaryCounts['Hadir'] + $summaryCounts['Dispen']) / $totalPertemuan) * 100, 1)
                : 0.0;

            $riwayatQuery = (clone $baseQuery)
                ->with(['jadwal.kelas', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran'])
                ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
                ->orderByDesc('tanggal')
                ->orderByDesc('id');

            $riwayat = $riwayatQuery->paginate(15)->withQueryString();
        }

        $daftarKelas = Kelas::query()->orderBy('nama_kelas')->get();
        $persentaseFormatted = number_format($persentaseKehadiran, 1, ',', '.').'%';
        $statusOptions = ['Hadir', 'Sakit', 'Izin', 'Dispen', 'Alpha'];

        return view('piket.riwayat-murid', compact(
            'search',
            'kelasId',
            'status',
            'daftarKelas',
            'tahunAjaranList',
            'selectedTahunAjaran',
            'selectedStudent',
            'muridList',
            'summaryCounts',
            'totalPertemuan',
            'persentaseFormatted',
            'riwayat',
            'statusOptions'
        ));
    }

    // Tindak lanjut orang tua: ubah penanda kontak dan kirim JSON atau redirect.
    public function toggleHubungi(Request $request, Absensi $absensi): JsonResponse|RedirectResponse
    {
        $absensi->sudah_dihubungi = ! $absensi->sudah_dihubungi;
        $absensi->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'sudah_dihubungi' => $absensi->sudah_dihubungi,
            ]);
        }

        return back()->with('success', 'Status kontak orang tua berhasil diperbarui.');
    }
}
