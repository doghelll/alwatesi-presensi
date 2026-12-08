<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Services\LaporanKehadiran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use ZipArchive;

class PiketExportLaporanTest extends TestCase
{
    use RefreshDatabase;

    private Guru $piket;

    private Kelas $kelas;

    private Jadwal $jadwal;

    private Murid $dimas;

    private Murid $alya;

    protected function setUp(): void
    {
        parent::setUp();

        $this->piket = Guru::factory()->piket()->create(['harus_ganti_password' => false]);
        $guru = Guru::factory()->guru()->create();
        $this->kelas = Kelas::create(['nama_kelas' => 'X IPA 2', 'tingkat' => '10', 'status' => 'aktif']);
        $ta = TahunAjaran::create(['nama' => '2026/2027 Ganjil', 'tanggal_mulai' => '2026-07-15', 'tanggal_selesai' => '2026-12-20', 'aktif' => true]);
        $mapel = MataPelajaran::create(['kode_mapel' => 'MAT', 'nama_mapel' => 'Matematika', 'status' => 'aktif']);
        $this->jadwal = Jadwal::create([
            'kelas_id' => $this->kelas->id, 'guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $ta->id, 'hari' => 'Senin', 'jam_ke' => 1,
        ]);

        $this->dimas = $this->murid('10241', 'Dimas Pratama', 1);
        $this->alya = $this->murid('10242', 'Alya Putri Maharani', 2);

        // Dimas: 3 Hadir, 1 Dispen, 1 Sakit, 1 Alpha (total 6) -> (3+1)/6 = 66,7%
        $this->catat($this->dimas, ['Hadir', 'Hadir', 'Hadir', 'Dispen', 'Sakit', 'Alpha']);
        // Alya: 4 Hadir -> 100%
        $this->catat($this->alya, ['Hadir', 'Hadir', 'Hadir', 'Hadir']);
    }

    private function murid(string $nis, string $nama, int $absen): Murid
    {
        return Murid::create([
            'nis' => $nis, 'nama' => $nama, 'jenis_kelamin' => 'L', 'nomor_absen' => $absen,
            'nama_wali' => 'Wali', 'kelas_id' => $this->kelas->id, 'status' => 'aktif',
        ]);
    }

    /**
     * @param  array<int, string>  $statuses
     */
    private function catat(Murid $murid, array $statuses): void
    {
        foreach ($statuses as $i => $status) {
            Absensi::create([
                'murid_id' => $murid->id, 'jadwal_id' => $this->jadwal->id,
                'tanggal' => now()->setDate(2026, 8, 3)->addDays($i)->toDateString(),
                'status' => $status, 'dicatat_oleh' => $this->piket->id,
            ]);
        }
    }

    public function test_preview_shows_summary_with_dispen_counted_as_present(): void
    {
        $response = $this->actingAs($this->piket)->get(route('piket.export'));

        $response->assertOk()
            ->assertSee('Dimas Pratama')
            ->assertSee('66,7%')
            ->assertSee('100%')
            ->assertSee('Rata-rata hadir');

        $ringkasan = $response->viewData('hasil')['ringkasan'];
        $this->assertSame(2, $ringkasan['murid']);
        $this->assertSame(10, $ringkasan['pertemuan']);
        $this->assertSame(1, $ringkasan['dispen']);
        $this->assertSame(1, $ringkasan['alpha']);
        // (7 hadir + 1 dispen) / 10
        $this->assertSame(80.0, $ringkasan['persen']);
    }

    public function test_filters_by_student_and_by_status(): void
    {
        // Dropdown murid memuat semua murid kelas, jadi periksa baris laporan lewat data view.
        $perMurid = $this->actingAs($this->piket)->get(route('piket.export', ['kelas_id' => $this->kelas->id, 'murid_id' => $this->alya->id]));
        $this->assertSame(['Alya Putri Maharani'], $perMurid->viewData('hasil')['rows']->pluck('nama')->all());

        $hanyaAlpha = $this->actingAs($this->piket)->get(route('piket.export', ['status' => 'Alpha']));
        $this->assertSame(['Dimas Pratama'], $hanyaAlpha->viewData('hasil')['rows']->pluck('nama')->all());
    }

    public function test_report_groups_by_schedule_class_not_current_student_class(): void
    {
        $kelasBaru = Kelas::create(['nama_kelas' => 'XI IPA 1', 'tingkat' => '11', 'status' => 'aktif']);
        $this->dimas->update(['kelas_id' => $kelasBaru->id]);

        $hasil = $this->actingAs($this->piket)->get(route('piket.export', ['kelas_id' => $this->kelas->id]))->viewData('hasil');
        $this->assertSame(2, $hasil['ringkasan']['murid'], 'murid yang naik kelas tetap masuk rekap kelas lamanya');

        $hasilBaru = $this->actingAs($this->piket)->get(route('piket.export', ['kelas_id' => $kelasBaru->id]))->viewData('hasil');
        $this->assertSame(0, $hasilBaru['ringkasan']['murid']);
    }

    public function test_zero_meetings_shows_dash_without_error(): void
    {
        $this->assertNull(LaporanKehadiran::persen(0, 0));
        $this->assertSame('-', LaporanKehadiran::formatPersen(null));

        $this->actingAs($this->piket)->get(route('piket.export', ['periode' => 'kustom', 'tanggal_mulai' => '2020-01-01', 'tanggal_selesai' => '2020-01-31']))
            ->assertOk()->assertSee('Belum ada data absensi');
    }

    public function test_custom_period_requires_valid_dates(): void
    {
        $this->actingAs($this->piket)->get(route('piket.export', ['periode' => 'kustom']))
            ->assertSessionHasErrors(['tanggal_mulai', 'tanggal_selesai']);

        $this->actingAs($this->piket)->get(route('piket.export', ['periode' => 'kustom', 'tanggal_mulai' => '2026-09-10', 'tanggal_selesai' => '2026-09-01']))
            ->assertSessionHasErrors('tanggal_selesai');
    }

    public function test_excel_export_is_a_valid_xlsx_with_separate_dispen_column(): void
    {
        $response = $this->actingAs($this->piket)->get(route('piket.export.excel', ['kelas_id' => $this->kelas->id]));

        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $response->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml') ?: '';
        $zip->close();

        $worksheet = IOFactory::load($path)->getActiveSheet();
        $this->assertSame('NIS', $worksheet->getCell('A4')->getValue());
        $this->assertSame('Nama Murid', $worksheet->getCell('B4')->getValue());
        $this->assertSame('Alya Putri Maharani', $worksheet->getCell('B5')->getValue());
        $this->assertSame('431268', $worksheet->getStyle('A4')->getFill()->getStartColor()->getRGB());
        $this->assertNotSame('431268', $worksheet->getStyle('A5')->getFill()->getStartColor()->getRGB());
        unlink($path);

        $this->assertStringContainsString('Dispen', $sharedStrings);
        $this->assertStringContainsString('Dimas Pratama', $sharedStrings);
        $this->assertStringContainsString('<v>0.667</v>', $sheet, 'persentase disimpan sebagai pecahan agar bisa diformat % di Excel');
    }

    public function test_pdf_export_returns_a_pdf_document(): void
    {
        $response = $this->actingAs($this->piket)->get(route('piket.export.pdf', ['kelas_id' => $this->kelas->id]));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('%%EOF', $response->getContent());
    }
}
