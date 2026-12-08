<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruRiwayatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_riwayat_displays_dispen_count_and_monthly_metrics_for_authenticated_teacher(): void
    {
        $this->travelTo('2026-03-15 10:00:00');

        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruLain = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $context = $this->createTeachingContext($guru);

        $murids = collect(range(1, 6))->map(fn (int $number) => Murid::create([
            'nis' => '2600'.$number,
            'nama' => 'Murid '.$number,
            'jenis_kelamin' => 'L',
            'nomor_absen' => $number,
            'nama_wali' => 'Wali '.$number,
            'kelas_id' => $context['kelas']->id,
            'status' => 'aktif',
        ]));

        foreach (['Hadir', 'Dispen', 'Dispen', 'Sakit', 'Izin', 'Alpha'] as $index => $status) {
            Absensi::create([
                'murid_id' => $murids[$index]->id,
                'jadwal_id' => $context['jadwal']->id,
                'tanggal' => '2026-03-10',
                'status' => $status,
                'dicatat_oleh' => $guru->id,
            ]);
        }

        Absensi::create([
            'murid_id' => $murids[0]->id,
            'jadwal_id' => $context['jadwal']->id,
            'tanggal' => '2026-02-10',
            'status' => 'Dispen',
            'dicatat_oleh' => $guru->id,
        ]);

        Absensi::create([
            'murid_id' => $murids[1]->id,
            'jadwal_id' => $context['jadwal']->id,
            'tanggal' => '2026-03-11',
            'status' => 'Dispen',
            'dicatat_oleh' => $guruLain->id,
        ]);

        $response = $this->actingAs($guru)->get(route('guru.riwayat'));

        $response->assertOk()
            ->assertViewIs('guru.riwayat')
            ->assertViewHas('totalSesi', 1)
            ->assertViewHas('totalHadir', 3)
            ->assertViewHas('totalSakitIzin', 2)
            ->assertViewHas('totalDispen', 2)
            ->assertViewHas('totalAlpha', 1)
            ->assertSee('Dispen')
            ->assertSee('2 Dispen');
    }

    public function test_guru_riwayat_filters_dispen_count_by_selected_month(): void
    {
        $this->travelTo('2026-03-15 10:00:00');

        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $context = $this->createTeachingContext($guru);

        $muridSatu = Murid::create([
            'nis' => '26101',
            'nama' => 'Murid Satu',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali Satu',
            'kelas_id' => $context['kelas']->id,
            'status' => 'aktif',
        ]);
        $muridDua = Murid::create([
            'nis' => '26102',
            'nama' => 'Murid Dua',
            'jenis_kelamin' => 'P',
            'nomor_absen' => 2,
            'nama_wali' => 'Wali Dua',
            'kelas_id' => $context['kelas']->id,
            'status' => 'aktif',
        ]);

        Absensi::create([
            'murid_id' => $muridSatu->id,
            'jadwal_id' => $context['jadwal']->id,
            'tanggal' => '2026-02-12',
            'status' => 'Dispen',
            'dicatat_oleh' => $guru->id,
        ]);
        Absensi::create([
            'murid_id' => $muridDua->id,
            'jadwal_id' => $context['jadwal']->id,
            'tanggal' => '2026-02-12',
            'status' => 'Dispen',
            'dicatat_oleh' => $guru->id,
        ]);
        Absensi::create([
            'murid_id' => $muridSatu->id,
            'jadwal_id' => $context['jadwal']->id,
            'tanggal' => '2026-03-12',
            'status' => 'Alpha',
            'dicatat_oleh' => $guru->id,
        ]);

        $response = $this->actingAs($guru)->get(route('guru.riwayat', ['bulan' => '2026-02']));

        $response->assertOk()
            ->assertViewHas('totalDispen', 2)
            ->assertViewHas('totalHadir', 2)
            ->assertViewHas('totalAlpha', 0)
            ->assertSee('2 Dispen');
    }

    public function test_non_teacher_cannot_access_guru_riwayat(): void
    {
        $piket = Guru::factory()->piket()->create(['harus_ganti_password' => false]);

        $this->actingAs($piket)
            ->get(route('guru.riwayat'))
            ->assertForbidden();
    }

    /**
     * @return array{kelas: Kelas, jadwal: Jadwal}
     */
    private function createTeachingContext(Guru $guru): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama' => '2025/2026 Genap',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-06-30',
            'aktif' => true,
        ]);
        $kelas = Kelas::create([
            'nama_kelas' => 'X IPA 2',
            'tingkat' => '10',
            'wali_kelas_id' => $guru->id,
            'status' => 'aktif',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'FIS',
            'nama_mapel' => 'Fisika',
            'status' => 'aktif',
        ]);
        JamPelajaran::create([
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ]);
        $jadwal = Jadwal::create([
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'hari' => 'Selasa',
            'jam_ke' => 1,
        ]);

        return compact('kelas', 'jadwal');
    }
}
