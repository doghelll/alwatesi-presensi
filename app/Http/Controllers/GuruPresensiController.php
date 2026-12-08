<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JadwalPengganti;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class GuruPresensiController extends Controller
{
    // Dashboard guru: gabungkan jadwal hari ini, rekap presensi, dan notifikasi jadwal.
    public function dashboard(): View
    {
        $hariArr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hariDefault = $hariArr[now()->dayOfWeek];
        // Jika hari Minggu (libur), otomatis gunakan jadwal 'Senin' agar fitur dapat langsung dicoba
        $hari = request('hari', $hariDefault === 'Minggu' ? 'Senin' : $hariDefault);
        $tanggal = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        // Cari jadwal pengganti yang berlaku hari ini.
        $jadwalPenggantiIds = JadwalPengganti::whereDate('tanggal', $tanggal)
            ->where('guru_pengganti_id', auth()->id())
            ->pluck('jadwal_id');

        $jadwalDigantiIds = JadwalPengganti::whereDate('tanggal', $tanggal)
            ->where('guru_pengganti_id', '!=', auth()->id())
            ->pluck('jadwal_id');

        // Ambil jadwal reguler hari ini yang tidak sedang digantikan guru lain.
        $jadwalUtama = auth()->user()->jadwal()
            ->with(['kelas', 'mataPelajaran', 'jamPelajaran', 'jadwalPengganti' => fn ($query) => $query->whereDate('tanggal', $tanggal)->with('guruPengganti')])
            ->withExists(['absensi as sudah_diabsen' => fn ($query) => $query->where('tanggal', $tanggal)])
            ->where('hari', $hari)
            ->whereNotIn('id', $jadwalDigantiIds)
            ->whereHas('kelas', fn ($query) => $query->where('status', 'aktif'))
            ->orderBy('jam_ke')
            ->get()
            ->each(function ($item) {
                $item->pengganti_hari_ini = $item->jadwalPengganti->first();
            });

        // Ambil jadwal pengganti yang ditugaskan kepada guru ini.
        $jadwalPengganti = Jadwal::with(['kelas', 'mataPelajaran', 'jamPelajaran', 'guru', 'jadwalPengganti' => fn ($query) => $query->whereDate('tanggal', $tanggal)->with('guruPengganti')])
            ->withExists(['absensi as sudah_diabsen' => fn ($query) => $query->where('tanggal', $tanggal)])
            ->whereIn('id', $jadwalPenggantiIds)
            ->get()
            ->each(function ($item) {
                $item->is_pengganti = true;
                $item->pengganti_hari_ini = $item->jadwalPengganti->first();
            });

        $jadwal = $jadwalUtama->concat($jadwalPengganti)->sortBy('jam_ke')->values();

        // Hitung jumlah jadwal, yang sudah diabsen, dan yang masih perlu tindakan.
        $totalJadwal = $jadwal->count();
        $sudahDiabsen = $jadwal->where('sudah_diabsen', true)->count();
        $perluTindakan = $totalJadwal - $sudahDiabsen;

        // Tentukan notifikasi untuk jadwal berlangsung, berikutnya, atau belum diabsen.
        $nextScheduleAlert = null;
        if ($totalJadwal > 0) {
            $ongoing = null;
            $upcoming = null;

            foreach ($jadwal as $item) {
                if ($item->jamPelajaran) {
                    $mulai = $item->jamPelajaran->jam_mulai;
                    $selesai = $item->jamPelajaran->jam_selesai;

                    if ($currentTime >= $mulai && $currentTime <= $selesai) {
                        $ongoing = $item;
                        break;
                    }

                    if ($currentTime < $mulai && ! $upcoming) {
                        $upcoming = $item;
                    }
                }
            }

            if ($ongoing) {
                $nextScheduleAlert = [
                    'type' => 'ongoing',
                    'message' => "Sedang berlangsung jam pelajaran di kelas {$ongoing->kelas->nama_kelas}.",
                ];
            } elseif ($upcoming) {
                $mulaiTime = Carbon::createFromTimeString($upcoming->jamPelajaran->jam_mulai);
                $diffMinutes = max(1, now()->diffInMinutes($mulaiTime, false));
                $nextScheduleAlert = [
                    'type' => 'upcoming',
                    'message' => "Jadwal berikutnya dimulai dalam {$diffMinutes} menit di {$upcoming->kelas->nama_kelas}.",
                ];
            } elseif ($perluTindakan > 0) {
                $nextScheduleAlert = [
                    'type' => 'pending',
                    'message' => "Ada {$perluTindakan} jadwal mengajar hari ini yang belum selesai diabsen.",
                ];
            } else {
                $nextScheduleAlert = [
                    'type' => 'completed',
                    'message' => 'Semua jadwal mengajar Anda hari ini telah selesai diabsen.',
                ];
            }
        }

        $tanggalFormatted = now()->locale('id')->isoFormat('dddd, D MMMM Y');

        return view('guru.dashboard', compact(
            'jadwal',
            'hari',
            'tanggal',
            'tanggalFormatted',
            'totalJadwal',
            'sudahDiabsen',
            'perluTindakan',
            'nextScheduleAlert',
        ));
    }

    // Form presensi: cek hak akses guru lalu tampilkan daftar murid dan absensi hari ini.
    public function create(Jadwal $jadwal): View
    {
        $tanggal = now()->toDateString();

        $penggantiHariIni = JadwalPengganti::where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $isOwner = $jadwal->guru_id === auth()->id() && ! $penggantiHariIni;
        $isPengganti = $penggantiHariIni?->guru_pengganti_id === auth()->id();

        abort_unless($isOwner || $isPengganti, 403, 'Anda tidak memiliki hak akses untuk jadwal ini.');

        $jadwal->load([
            'kelas.muridAktif' => fn ($query) => $query->orderBy('nomor_absen'),
            'mataPelajaran',
            'jamPelajaran',
            'guru',
            'jadwalPengganti' => fn ($query) => $query->whereDate('tanggal', $tanggal)->with('guruPengganti'),
        ]);
        $jadwalPengganti = $jadwal->jadwalPengganti->first();

        $absensi = $jadwal->absensi()->where('tanggal', $tanggal)->get()->keyBy('murid_id');
        $sudahDiabsenSebelumnya = $absensi->isNotEmpty();
        $tanggalFormatted = now()->locale('id')->isoFormat('dddd, D MMMM Y');

        return view('guru.presensi', compact(
            'jadwal',
            'jadwalPengganti',
            'absensi',
            'tanggal',
            'tanggalFormatted',
            'sudahDiabsenSebelumnya',
        ));
    }

    // Simpan presensi kelas setelah memeriksa hak akses dan memvalidasi data murid.
    public function store(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $tanggal = now()->toDateString();

        $penggantiHariIni = JadwalPengganti::where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $isOwner = $jadwal->guru_id === auth()->id() && ! $penggantiHariIni;
        $isPengganti = $penggantiHariIni?->guru_pengganti_id === auth()->id();

        abort_unless($isOwner || $isPengganti, 403, 'Anda tidak memiliki hak akses untuk jadwal ini.');

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:Hadir,Sakit,Izin,Dispen,Alpha'],
            'catatan' => ['nullable', 'array'],
            'catatan.*' => ['nullable', 'string', 'max:500'],
        ]);

        if ($jadwal->absensi()->where('tanggal', $data['tanggal'])->exists()) {
            return redirect()
                ->route('guru.dashboard')
                ->with('error', 'Presensi untuk jadwal ini sudah dicatat. Koreksi absensi hanya dapat dilakukan oleh Guru Piket.');
        }

        $muridIds = $jadwal->kelas->muridAktif()->pluck('id');
        foreach ($muridIds as $muridId) {
            if (! array_key_exists($muridId, $data['status'])) {
                continue;
            }

            Absensi::updateOrCreate(
                ['murid_id' => $muridId, 'jadwal_id' => $jadwal->id, 'tanggal' => $data['tanggal']],
                [
                    'status' => $data['status'][$muridId],
                    'catatan' => $data['catatan'][$muridId] ?? null,
                    'dicatat_oleh' => auth()->id(),
                ],
            );
        }

        AuditLog::catat(
            'absensi',
            'simpan',
            'Menyimpan presensi kelas '.$jadwal->kelas->nama_kelas.' ('.$jadwal->mataPelajaran?->nama_mapel.') tanggal '.$data['tanggal'],
            $jadwal,
        );

        return redirect()->route('guru.dashboard')->with('success', 'Presensi kelas '.$jadwal->kelas->nama_kelas.' berhasil disimpan.');
    }

    // Riwayat presensi: terapkan filter, hitung ringkasan, dan kelompokkan data per sesi.
    public function riwayat(Request $request): View
    {
        $selectedBulan = $request->input('bulan', now()->format('Y-m'));
        $kelasId = $request->input('kelas_id');
        $search = $request->input('q');

        try {
            $carbonBulan = Carbon::createFromFormat('Y-m', $selectedBulan);
        } catch (\Exception $e) {
            $carbonBulan = now();
            $selectedBulan = now()->format('Y-m');
        }

        $year = $carbonBulan->year;
        $month = $carbonBulan->month;

        // Siapkan daftar kelas yang diajar guru untuk pilihan filter.
        $daftarKelas = auth()->user()->jadwal()
            ->with('kelas')
            ->get()
            ->pluck('kelas')
            ->unique('id')
            ->filter()
            ->values();

        $statusCounts = Absensi::query()
            ->where('dicatat_oleh', auth()->id())
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $totalHadir = (int) ($statusCounts['Hadir'] ?? 0) + (int) ($statusCounts['Dispen'] ?? 0);
        $totalSakitIzin = (int) ($statusCounts['Sakit'] ?? 0) + (int) ($statusCounts['Izin'] ?? 0);
        $totalDispen = (int) ($statusCounts['Dispen'] ?? 0);
        $totalAlpha = (int) ($statusCounts['Alpha'] ?? 0);

        // Ambil data presensi yang dicatat guru pada bulan yang dipilih.
        $sesiQuery = Absensi::query()
            ->where('dicatat_oleh', auth()->id())
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->with(['jadwal.kelas', 'jadwal.mataPelajaran', 'jadwal.jamPelajaran']);

        if ($kelasId) {
            $sesiQuery->whereHas('jadwal', fn ($q) => $q->where('kelas_id', $kelasId));
        }

        if ($search) {
            $sesiQuery->whereHas('jadwal', function ($q) use ($search) {
                $q->whereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$search}%"))
                    ->orWhereHas('mataPelajaran', fn ($m) => $m->where('nama_mapel', 'like', "%{$search}%"));
            });
        }

        $allAbsensi = $sesiQuery->get();

        // Kelompokkan presensi berdasarkan tanggal dan jadwal agar menjadi sesi.
        $sesiList = $allAbsensi->groupBy(fn ($item) => $item->tanggal->toDateString().'_'.$item->jadwal_id)
            ->map(function ($items) {
                $first = $items->first();
                $hadir = $items->where('status', 'Hadir')->count();
                $sakit = $items->where('status', 'Sakit')->count();
                $izin = $items->where('status', 'Izin')->count();
                $dispen = $items->where('status', 'Dispen')->count();
                $alpha = $items->where('status', 'Alpha')->count();

                $ringkasanArr = [];
                if ($hadir > 0) {
                    $ringkasanArr[] = "{$hadir} Hadir";
                }
                if ($sakit > 0) {
                    $ringkasanArr[] = "{$sakit} Sakit";
                }
                if ($izin > 0) {
                    $ringkasanArr[] = "{$izin} Izin";
                }
                if ($dispen > 0) {
                    $ringkasanArr[] = "{$dispen} Dispen";
                }
                if ($alpha > 0) {
                    $ringkasanArr[] = "{$alpha} Alpha";
                }

                $ringkasan = implode(' - ', $ringkasanArr);

                return (object) [
                    'tanggal' => $first->tanggal,
                    'tanggal_formatted' => $first->tanggal->locale('id')->isoFormat('D MMM Y'),
                    'jadwal' => $first->jadwal,
                    'ringkasan' => $ringkasan ?: 'Semua Hadir',
                    'can_edit' => $first->tanggal->isToday(),
                ];
            })
            ->sortByDesc(fn ($item) => $item->tanggal->toDateString())
            ->values();

        $totalSesi = $sesiList->count();

        // Sediakan pilihan bulan dari bulan ini hingga lima bulan sebelumnya.
        $rentangBulan = [];
        for ($i = 0; $i < 6; $i++) {
            $dt = now()->subMonths($i);
            $rentangBulan[$dt->format('Y-m')] = $dt->locale('id')->isoFormat('MMMM Y');
        }

        return view('guru.riwayat', compact(
            'sesiList',
            'daftarKelas',
            'selectedBulan',
            'kelasId',
            'search',
            'totalSesi',
            'totalHadir',
            'totalSakitIzin',
            'totalDispen',
            'totalAlpha',
            'rentangBulan'
        ));
    }

    // Profil guru: tampilkan data akun dan mata pelajaran yang diajar.
    public function profil(): View
    {
        /** @var Guru $guru */
        $guru = auth()->user();
        $mapelList = $guru->jadwal()->with('mataPelajaran')->get()->pluck('mataPelajaran.nama_mapel')->unique()->filter()->values();
        $mapelUtama = $mapelList->implode(', ') ?: 'Matematika';

        return view('guru.profil', compact('guru', 'mapelUtama'));
    }

    // Perbarui nama guru pada profil.
    public function updateProfil(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
        ]);

        /** @var Guru $guru */
        $guru = auth()->user();
        $guru->update(['nama' => $data['nama']]);

        return redirect()->route($guru->isPiket() ? 'piket.profil' : 'guru.profil')
            ->with('success', 'Informasi profil berhasil diperbarui.');
    }

    // Unggah foto profil baru dan hapus foto sebelumnya setelah pembaruan berhasil.
    public function updateFotoProfil(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'foto_profil' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        /** @var Guru $guru */
        $guru = auth()->user();
        $fotoLama = $guru->foto_profil;
        $fotoBaru = $data['foto_profil']->storePublicly('foto-profil', 'public');

        // Jangan perbarui profil jika file baru gagal disimpan.
        if ($fotoBaru === false) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        $guru->update(['foto_profil' => $fotoBaru]);

        if ($fotoLama !== null
            && Storage::disk('public')->exists($fotoLama)
            && ! Storage::disk('public')->delete($fotoLama)) {
            throw new RuntimeException('Foto profil baru tersimpan, tetapi foto lama gagal dihapus.');
        }

        return redirect()->route($guru->isPiket() ? 'piket.profil' : 'guru.profil')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }
}
