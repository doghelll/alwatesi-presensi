<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun rekap kehadiran murid per periode untuk pratinjau, PDF, dan Excel.
 *
 * Aturan (PRD 5.2 & 5.6): persentase = (Hadir + Dispen) / total pertemuan, dan rekap
 * dikelompokkan lewat kelas pada jadwal, bukan kelas murid saat ini.
 */
class LaporanKehadiran
{
    public const STATUS = ['Hadir', 'Sakit', 'Dispen', 'Izin', 'Alpha'];

    /**
     * @param  array{periode?: ?string, tanggal_mulai?: ?string, tanggal_selesai?: ?string, kelas_id?: ?int, murid_id?: ?int, mapel_id?: ?int, guru_id?: ?int, status?: ?string}  $filter
     * @return array{rows: Collection<int, array<string, mixed>>, rankingAlpha: Collection<int, array<string, mixed>>, rekapKelas: Collection<int, array<string, mixed>>, rekapGuru: Collection<int, array<string, mixed>>, ringkasan: array<string, mixed>, judul: string, periodeLabel: string, tahunAjaran: ?TahunAjaran, hariEfektif: int}
     */
    public function susun(array $filter): array
    {
        $tahunAjaran = $this->resolveTahunAjaran($filter['periode'] ?? null);
        $kustom = ($filter['periode'] ?? null) === 'kustom';

        if ($kustom) {
            $mulai = Carbon::parse($filter['tanggal_mulai'])->startOfDay();
            $selesai = Carbon::parse($filter['tanggal_selesai'])->startOfDay();
        } else {
            $mulai = $tahunAjaran?->tanggal_mulai?->copy() ?? today();
            $selesai = $tahunAjaran?->tanggal_selesai?->copy() ?? today();
        }

        $kelasId = $filter['kelas_id'] ?? null;
        $muridId = $filter['murid_id'] ?? null;
        $mapelId = $filter['mapel_id'] ?? null;
        $guruId = $filter['guru_id'] ?? null;
        $statusFilter = $filter['status'] ?? null;

        $query = DB::table('absensi')
            ->join('murid', 'murid.id', '=', 'absensi.murid_id')
            ->join('jadwal', 'jadwal.id', '=', 'absensi.jadwal_id')
            ->whereBetween('absensi.tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->when(! $kustom && $tahunAjaran, fn ($q) => $q->where('jadwal.tahun_ajaran_id', $tahunAjaran->id))
            ->when($kelasId, fn ($q) => $q->where('jadwal.kelas_id', $kelasId))
            ->when($muridId, fn ($q) => $q->where('absensi.murid_id', $muridId))
            ->when($mapelId, fn ($q) => $q->where('jadwal.mapel_id', $mapelId))
            ->when($guruId, fn ($q) => $q->where('jadwal.guru_id', $guruId));

        $hariEfektif = (clone $query)->distinct()->count('absensi.tanggal');

        $perMurid = (clone $query)
            ->selectRaw('murid.id as murid_id, murid.nis, murid.nama, absensi.status, COUNT(*) as jumlah')
            ->groupBy('murid.id', 'murid.nis', 'murid.nama', 'absensi.status')
            ->orderBy('murid.nama')
            ->get()
            ->groupBy('murid_id');

        $rows = $perMurid->map(function (Collection $items) {
            $hitung = array_fill_keys(self::STATUS, 0);
            foreach ($items as $item) {
                $hitung[$item->status] = (int) $item->jumlah;
            }
            $total = array_sum($hitung);
            $first = $items->first();

            return [
                'nis' => $first->nis,
                'nama' => $first->nama,
                'hadir' => $hitung['Hadir'],
                'sakit' => $hitung['Sakit'],
                'dispen' => $hitung['Dispen'],
                'izin' => $hitung['Izin'],
                'alpha' => $hitung['Alpha'],
                'total' => $total,
                'persen' => self::persen($hitung['Hadir'] + $hitung['Dispen'], $total),
            ];
        })->values();

        if ($statusFilter) {
            $kunci = strtolower($statusFilter);
            $rows = $rows->filter(fn (array $r) => $r[$kunci] > 0)->values();
        }

        $rankingAlpha = $rows
            ->filter(fn (array $r) => $r['alpha'] > 0)
            ->sortBy([['alpha', 'desc'], ['nama', 'asc']])
            ->take(10)
            ->values();

        $rekapKelas = $this->buildRekapGroup(
            (clone $query)
                ->join('kelas', 'kelas.id', '=', 'jadwal.kelas_id')
                ->selectRaw('kelas.id as group_id, kelas.nama_kelas as label, absensi.status, COUNT(*) as jumlah')
                ->groupBy('kelas.id', 'kelas.nama_kelas', 'absensi.status')
                ->orderBy('kelas.nama_kelas')
                ->get()
                ->groupBy('group_id')
        );

        $rekapGuru = $this->buildRekapGroup(
            (clone $query)
                ->join('guru', 'guru.id', '=', 'jadwal.guru_id')
                ->selectRaw('guru.id as group_id, guru.nama as label, absensi.status, COUNT(*) as jumlah')
                ->groupBy('guru.id', 'guru.nama', 'absensi.status')
                ->orderBy('guru.nama')
                ->get()
                ->groupBy('group_id')
        );

        $totalPertemuan = $rows->sum('total');

        return [
            'rows' => $rows,
            'rankingAlpha' => $rankingAlpha,
            'rekapKelas' => $rekapKelas,
            'rekapGuru' => $rekapGuru,
            'ringkasan' => [
                'murid' => $rows->count(),
                'pertemuan' => $totalPertemuan,
                'persen' => self::persen($rows->sum('hadir') + $rows->sum('dispen'), $totalPertemuan),
                'sakit' => $rows->sum('sakit'),
                'dispen' => $rows->sum('dispen'),
                'izin' => $rows->sum('izin'),
                'alpha' => $rows->sum('alpha'),
            ],
            'judul' => $this->judul($kelasId, $muridId),
            'periodeLabel' => $this->periodeLabel($mulai, $selesai),
            'tahunAjaran' => $tahunAjaran,
            'hariEfektif' => $hariEfektif,
        ];
    }

    /**
     * Persentase dalam angka (1 desimal), atau null bila belum ada pertemuan (ditampilkan "-").
     */
    public static function persen(int|float $hadir, int|float $total): ?float
    {
        return $total > 0 ? round(($hadir / $total) * 100, 1) : null;
    }

    public static function formatPersen(?float $persen): string
    {
        if ($persen === null) {
            return '-';
        }

        return ($persen == floor($persen) ? number_format($persen, 0) : number_format($persen, 1, ',', '.')).'%';
    }

    private function resolveTahunAjaran(?string $periode): ?TahunAjaran
    {
        if ($periode && ctype_digit($periode)) {
            return TahunAjaran::query()->find((int) $periode);
        }

        if ($periode === 'kustom') {
            return null;
        }

        return TahunAjaran::query()->aktif()->first() ?? TahunAjaran::query()->orderByDesc('tanggal_mulai')->first();
    }

    private function judul(?int $kelasId, ?int $muridId): string
    {
        if ($muridId && $murid = Murid::query()->find($muridId)) {
            return $murid->nama;
        }

        return $kelasId && ($kelas = Kelas::query()->find($kelasId)) ? $kelas->nama_kelas : 'Semua Kelas';
    }

    private function periodeLabel(Carbon $mulai, Carbon $selesai): string
    {
        $mulai = $mulai->copy()->locale('id');
        $selesai = $selesai->copy()->locale('id');

        return $mulai->translatedFormat('d F Y').' – '.$selesai->translatedFormat('d F Y');
    }

    /**
     * @param  Collection<int|string, Collection<int, object>>  $grouped
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRekapGroup(Collection $grouped): Collection
    {
        return $grouped->map(function (Collection $items) {
            $hitung = array_fill_keys(self::STATUS, 0);
            foreach ($items as $item) {
                $hitung[$item->status] = (int) $item->jumlah;
            }
            $total = array_sum($hitung);

            return [
                'label' => $items->first()->label,
                'hadir' => $hitung['Hadir'],
                'sakit' => $hitung['Sakit'],
                'dispen' => $hitung['Dispen'],
                'izin' => $hitung['Izin'],
                'alpha' => $hitung['Alpha'],
                'total' => $total,
                'persen' => self::persen($hitung['Hadir'] + $hitung['Dispen'], $total),
            ];
        })->values();
    }
}
