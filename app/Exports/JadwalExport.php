<?php

namespace App\Exports;

use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JadwalExport implements FromArray, WithColumnWidths, WithStyles, WithTitle
{
    private const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /** @var array<int, array{dayRow: int, headerRow: int, subHeaderRow: int, endRow: int}> */
    private array $daySections = [];

    private int $kelasCount = 0;

    public function __construct(private TahunAjaran $tahunAjaran) {}

    public function title(): string
    {
        return 'Jadwal KBM';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $kelasList = Kelas::query()->aktif()->orderBy('nama_kelas')->get();
        $jamList = JamPelajaran::query()->orderBy('jam_ke')->get();
        $jadwalMap = Jadwal::query()
            ->with(['mataPelajaran', 'guru'])
            ->where('tahun_ajaran_id', $this->tahunAjaran->id)
            ->get()
            ->groupBy(fn (Jadwal $j) => "{$j->hari}-{$j->jam_ke}-{$j->kelas_id}");

        $this->kelasCount = $kelasList->count();

        $rows = [
            ['JADWAL KBM'],
            ['SMK ALWATESI'],
            ['T.A. '.$this->tahunAjaran->nama],
            [''],
        ];

        $adaSabtu = $jadwalMap->keys()->contains(fn (string $key) => str_starts_with($key, 'Sabtu-'));
        $maxHari = $adaSabtu ? 6 : 5;

        for ($hari = 1; $hari <= $maxHari; $hari++) {
            $namaHari = self::NAMA_HARI[$hari];
            $rows[] = [strtoupper($namaHari)];
            $dayRow = count($rows);

            $headerKelas = ['WAKTU'];
            $headerSub = [''];
            foreach ($kelasList as $kelas) {
                array_push($headerKelas, $kelas->nama_kelas, '', '');
                array_push($headerSub, 'R', 'MAPEL', 'G');
            }

            $rows[] = $headerKelas;
            $headerRow = count($rows);

            $rows[] = $headerSub;
            $subHeaderRow = count($rows);

            foreach ($jamList as $jam) {
                $waktu = str_replace(':', '.', substr((string) $jam->jam_mulai, 0, 5))
                    .' - '
                    .str_replace(':', '.', substr((string) $jam->jam_selesai, 0, 5));
                $row = [$waktu];

                foreach ($kelasList as $kelas) {
                    /** @var Jadwal|null $jadwal */
                    $jadwal = $jadwalMap->get("{$namaHari}-{$jam->jam_ke}-{$kelas->id}")?->first();
                    array_push(
                        $row,
                        $jadwal?->ruang ?? '',
                        $jadwal?->mataPelajaran?->nama_mapel ?? '',
                        $jadwal?->guru?->nama ?? ''
                    );
                }

                $rows[] = $row;
            }

            $this->daySections[] = [
                'dayRow' => $dayRow,
                'headerRow' => $headerRow,
                'subHeaderRow' => $subHeaderRow,
                'endRow' => count($rows),
            ];

            $rows[] = [''];
        }

        return $rows;
    }

    /**
     * @return array<string, float|int>
     */
    public function columnWidths(): array
    {
        $widths = ['A' => 15];
        $colIndex = 2;

        for ($i = 0; $i < $this->kelasCount; $i++) {
            $widths[Coordinate::stringFromColumnIndex($colIndex++)] = 11;
            $widths[Coordinate::stringFromColumnIndex($colIndex++)] = 16;
            $widths[Coordinate::stringFromColumnIndex($colIndex++)] = 20;
        }

        return $widths;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastCol = $this->kelasCount > 0
            ? Coordinate::stringFromColumnIndex(1 + ($this->kelasCount * 3))
            : 'A';

        $headerFill = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'D8D8D8'],
        ];

        $centerAlign = [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ];

        $thinBorders = [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => '000000'],
            ],
        ];

        // Judul utama (baris 1-3)
        foreach ([1, 2, 3] as $titleRow) {
            if ($lastCol !== 'A') {
                $sheet->mergeCells("A{$titleRow}:{$lastCol}{$titleRow}");
            }
            $sheet->getStyle("A{$titleRow}:{$lastCol}{$titleRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => $centerAlign,
            ]);
        }

        // Setiap blok hari
        foreach ($this->daySections as $section) {
            $dayRow = $section['dayRow'];
            $headerRow = $section['headerRow'];
            $subHeaderRow = $section['subHeaderRow'];
            $endRow = $section['endRow'];

            if ($lastCol !== 'A') {
                $sheet->mergeCells("A{$dayRow}:{$lastCol}{$dayRow}");
            }

            $sheet->mergeCells("A{$headerRow}:A{$subHeaderRow}");

            for ($i = 0; $i < $this->kelasCount; $i++) {
                $c1 = Coordinate::stringFromColumnIndex(2 + ($i * 3));
                $c3 = Coordinate::stringFromColumnIndex(4 + ($i * 3));
                $sheet->mergeCells("{$c1}{$headerRow}:{$c3}{$headerRow}");
            }

            // Header hari + header kelas & subheader (R, MAPEL, G)
            $sheet->getStyle("A{$dayRow}:{$lastCol}{$subHeaderRow}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => $headerFill,
                'alignment' => $centerAlign,
            ]);

            // Kolom WAKTU rata tengah
            $sheet->getStyle("A{$headerRow}:A{$endRow}")->getAlignment()->applyFromArray($centerAlign);

            // Border tipis untuk seluruh tabel hari
            $sheet->getStyle("A{$dayRow}:{$lastCol}{$endRow}")->applyFromArray([
                'borders' => $thinBorders,
            ]);
        }

        return [];
    }
}
