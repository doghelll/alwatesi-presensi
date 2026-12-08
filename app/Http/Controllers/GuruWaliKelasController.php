<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Murid;
use App\Models\WaliKelasTindakLanjut;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuruWaliKelasController extends Controller
{
    // Halaman wali kelas: tampilkan catatan presensi dan ringkasan murid di kelas yang diampu.
    public function index(Request $request): View
    {
        /** @var Guru $guru */
        $guru = auth()->user();

        $daftarKelas = $guru->kelasWali()
            ->aktif()
            ->orderBy('nama_kelas')
            ->get();

        abort_unless(
            $daftarKelas->isNotEmpty(),
            403,
            'Akses ditolak. Halaman ini khusus untuk Guru yang menjadi Wali Kelas.'
        );

        // Validasi filter kelas, bulan, murid, dan status presensi.
        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'murid_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:Hadir,Sakit,Izin,Dispen,Alpha'],
        ]);

        $selectedKelasId = isset($filters['kelas_id']) ? (int) $filters['kelas_id'] : null;

        if ($selectedKelasId !== null) {
            // Pastikan wali kelas hanya dapat memilih kelas yang menjadi tanggung jawabnya.
            abort_unless(
                $daftarKelas->contains('id', $selectedKelasId),
                403,
                'Anda tidak memiliki akses ke kelas tersebut.'
            );
        }

        $targetKelasIds = $selectedKelasId !== null
            ? collect([$selectedKelasId])
            : $daftarKelas->pluck('id');

        $selectedBulan = $filters['bulan'] ?? now()->format('Y-m');
        $carbonBulan = Carbon::createFromFormat('!Y-m', $selectedBulan)->startOfMonth();

        $daftarMurid = Murid::query()
            ->aktif()
            ->whereIn('kelas_id', $targetKelasIds)
            ->orderBy('nama')
            ->get(['id', 'nis', 'nama', 'kelas_id']);

        $selectedMuridId = isset($filters['murid_id']) ? (int) $filters['murid_id'] : null;

        if ($selectedMuridId !== null) {
            // Pastikan murid berada di kelas binaan, lalu cocokkan dengan filter kelas aktif.
            $allowedMuridIds = Murid::query()
                ->whereIn('kelas_id', $daftarKelas->pluck('id'))
                ->pluck('id');

            abort_unless(
                $allowedMuridIds->contains($selectedMuridId),
                403,
                'Anda tidak memiliki akses ke murid tersebut.'
            );

            $muridDalamTarget = Murid::query()
                ->whereIn('kelas_id', $targetKelasIds)
                ->where('id', $selectedMuridId)
                ->exists();

            if (! $muridDalamTarget) {
                $selectedMuridId = null;
            }
        }

        $selectedStatus = $filters['status'] ?? null;

        // Ambil presensi yang memiliki catatan atau status yang perlu perhatian wali kelas.
        $baseQuery = Absensi::query()
            ->whereHas('murid', fn (Builder $query) => $query->whereIn('kelas_id', $targetKelasIds))
            ->whereYear('tanggal', $carbonBulan->year)
            ->whereMonth('tanggal', $carbonBulan->month)
            ->where(function (Builder $query): void {
                $query->where(function (Builder $noteQuery): void {
                    $noteQuery->whereNotNull('catatan')
                        ->whereRaw("TRIM(catatan) != ''");
                })->orWhereIn('status', ['Sakit', 'Izin', 'Dispen', 'Alpha']);
            });

        // Hitung ringkasan temuan sebelum filter murid/status pada daftar.
        $totalTemuan = (clone $baseQuery)->count();
        $totalCatatan = (clone $baseQuery)
            ->whereNotNull('catatan')
            ->whereRaw("TRIM(catatan) != ''")
            ->count();
        $totalAlpha = (clone $baseQuery)->where('status', 'Alpha')->count();
        $belumDitindaklanjuti = (clone $baseQuery)
            ->whereDoesntHave('tindakLanjutWaliKelas', fn (Builder $query) => $query->where('wali_kelas_id', $guru->id))
            ->count();

        // Muat detail murid dan tindak lanjut, lalu tampilkan hasil sesuai filter dan halaman.
        $catatanList = (clone $baseQuery)
            ->when($selectedMuridId !== null, fn (Builder $query) => $query->where('murid_id', $selectedMuridId))
            ->when($selectedStatus !== null, fn (Builder $query) => $query->where('status', $selectedStatus))
            ->with([
                'murid:id,nis,nama,kelas_id',
                'murid.kelas:id,nama_kelas',
                'jadwal:id,kelas_id,mata_pelajaran_id,jam_ke',
                'jadwal.mataPelajaran:id,nama_mapel',
                'pencatat:id,nama',
                'tindakLanjutWaliKelas' => fn ($query) => $query
                    ->where('wali_kelas_id', $guru->id)
                    ->latest('ditindaklanjuti_at'),
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $rentangBulan = [];
        for ($i = 0; $i < 6; $i++) {
            $dt = now()->startOfMonth()->subMonths($i);
            $rentangBulan[$dt->format('Y-m')] = $dt->locale('id')->isoFormat('MMMM Y');
        }

        if (! array_key_exists($selectedBulan, $rentangBulan)) {
            $rentangBulan[$selectedBulan] = $carbonBulan->locale('id')->isoFormat('MMMM Y');
        }

        $statusOptions = ['Hadir', 'Sakit', 'Izin', 'Dispen', 'Alpha'];
        $periodeLabel = $carbonBulan->locale('id')->isoFormat('MMMM Y');

        return view('guru.wali-kelas', compact(
            'daftarKelas',
            'daftarMurid',
            'rentangBulan',
            'statusOptions',
            'selectedKelasId',
            'selectedBulan',
            'selectedMuridId',
            'selectedStatus',
            'periodeLabel',
            'totalTemuan',
            'totalCatatan',
            'totalAlpha',
            'belumDitindaklanjuti',
            'catatanList',
        ));
    }

    // Simpan tindak lanjut wali kelas untuk catatan presensi murid.
    public function storeTindakLanjut(Request $request, Absensi $absensi): RedirectResponse
    {
        /** @var Guru $guru */
        $guru = auth()->user();

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        // Pastikan absensi berasal dari murid di kelas aktif yang diampu wali kelas.
        abort_unless(
            $guru->kelasWali()
                ->aktif()
                ->whereKey($absensi->murid()->value('kelas_id'))
                ->exists(),
            403,
            'Anda tidak memiliki akses untuk menindaklanjuti absensi ini.'
        );

        WaliKelasTindakLanjut::updateOrCreate(
            [
                'absensi_id' => $absensi->id,
                'wali_kelas_id' => $guru->id,
            ],
            [
                'catatan' => $data['catatan'] ?? null,
                'ditindaklanjuti_at' => now(),
            ],
        );

        return back()->with('success', 'Tindak lanjut murid berhasil disimpan.');
    }
}
