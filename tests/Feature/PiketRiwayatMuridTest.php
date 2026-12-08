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

class PiketRiwayatMuridTest extends TestCase
{
    use RefreshDatabase;

    public function test_piket_can_view_student_history_scoped_to_selected_class_and_academic_period(): void
    {
        $data = $this->createAttendanceHistory();

        $response = $this->actingAs($data['piket'])->get(route('piket.riwayat', [
            'murid_id' => $data['murid']->id,
            'kelas_id' => $data['kelasRiwayat']->id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
        ]));

        $response->assertOk()
            ->assertViewIs('piket.riwayat-murid')
            ->assertDontSee('Hasil pencarian')
            ->assertSee('75,0%')
            ->assertSee('X IPA 1')
            ->assertSee('Wali Kelas: '.$data['guru']->nama)
            ->assertSee('Hubungi Wali')
            ->assertSee('https://wa.me/628123456789')
            ->assertSee('Matematika')
            ->assertSee('Hadir')
            ->assertSee('Dispen')
            ->assertSee('Sakit');
    }

    public function test_piket_can_search_student_by_nis_before_opening_history(): void
    {
        $data = $this->createAttendanceHistory();

        $response = $this->actingAs($data['piket'])->get(route('piket.riwayat', [
            'q' => '31245',
            'kelas_id' => $data['kelasRiwayat']->id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
        ]));

        $response->assertOk()
            ->assertSee('Dimas Pratama')
            ->assertSee('31245')
            ->assertDontSee('Riwayat Kehadiran');
    }

    public function test_history_defaults_to_the_student_list_without_opening_a_student_history(): void
    {
        $data = $this->createAttendanceHistory();

        $response = $this->actingAs($data['piket'])->get(route('piket.riwayat'));

        $response->assertOk()
            ->assertSee('Daftar Murid')
            ->assertSee('Dimas Pratama')
            ->assertDontSee('60,0%')
            ->assertDontSee('Riwayat Kehadiran');
    }

    public function test_history_percentage_is_zero_when_student_has_no_attendance_in_selected_period(): void
    {
        $data = $this->createAttendanceHistory();
        $murid = Murid::create([
            'nis' => '31246',
            'nama' => 'Siswa Tanpa Riwayat',
            'jenis_kelamin' => 'P',
            'nomor_absen' => 2,
            'nama_wali' => 'Wali Murid',
            'kelas_id' => $data['kelasRiwayat']->id,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($data['piket'])->get(route('piket.riwayat', [
            'murid_id' => $murid->id,
            'kelas_id' => $data['kelasRiwayat']->id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
        ]));

        $response->assertOk()
            ->assertSee('0,0%')
            ->assertSee('Belum ada riwayat kehadiran');
    }

    public function test_status_filter_limits_history_rows_without_changing_summary(): void
    {
        $data = $this->createAttendanceHistory();

        $response = $this->actingAs($data['piket'])->get(route('piket.riwayat', [
            'murid_id' => $data['murid']->id,
            'kelas_id' => $data['kelasRiwayat']->id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'status' => 'Sakit',
        ]));

        $response->assertOk()
            ->assertSee('75,0%')
            ->assertSee('Senin, 24 Nov 2025')
            ->assertDontSee('3 Nov 2025');
    }

    public function test_invalid_history_filters_are_rejected(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);

        $response = $this->actingAs($piket)->get(route('piket.riwayat', [
            'kelas_id' => 999,
        ]));

        $response->assertSessionHasErrors(['kelas_id']);
    }

    public function test_teacher_cannot_access_student_history(): void
    {
        $guru = Guru::factory()->guru()->create([
            'harus_ganti_password' => false,
        ]);

        $this->actingAs($guru)
            ->get(route('piket.riwayat'))
            ->assertForbidden();
    }

    /**
     * @return array{
     *     piket: Guru,
     *     guru: Guru,
     *     murid: Murid,
     *     kelasRiwayat: Kelas,
     *     tahunAjaran: TahunAjaran
     * }
     */
    private function createAttendanceHistory(): array
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $guru = Guru::factory()->guru()->create();

        $tahunAjaran = TahunAjaran::create([
            'nama' => '2025/2026 Ganjil',
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2025-12-31',
            'aktif' => true,
        ]);
        $tahunAjaranLama = TahunAjaran::create([
            'nama' => '2024/2025 Genap',
            'tanggal_mulai' => '2025-01-01',
            'tanggal_selesai' => '2025-06-30',
            'aktif' => false,
        ]);

        $kelasRiwayat = Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $guru->id,
            'status' => 'aktif',
        ]);
        $kelasSaatIni = Kelas::create([
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => '11',
            'wali_kelas_id' => $guru->id,
            'status' => 'aktif',
        ]);
        $mataPelajaran = MataPelajaran::create([
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika',
            'status' => 'aktif',
        ]);
        JamPelajaran::create([
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ]);
        JamPelajaran::create([
            'jam_ke' => 2,
            'jam_mulai' => '07:45',
            'jam_selesai' => '08:30',
        ]);

        $murid = Murid::create([
            'nis' => '31245',
            'nama' => 'Dimas Pratama',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 1,
            'nama_wali' => 'Arif Pratama',
            'no_hp_wali' => '08123456789',
            'kelas_id' => $kelasSaatIni->id,
            'status' => 'aktif',
        ]);

        $jadwalRiwayat = Jadwal::create([
            'kelas_id' => $kelasRiwayat->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mataPelajaran->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'hari' => 'Senin',
            'jam_ke' => 1,
        ]);
        $jadwalKelasLain = Jadwal::create([
            'kelas_id' => $kelasSaatIni->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mataPelajaran->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'hari' => 'Selasa',
            'jam_ke' => 2,
        ]);
        $jadwalPeriodeLama = Jadwal::create([
            'kelas_id' => $kelasRiwayat->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mataPelajaran->id,
            'tahun_ajaran_id' => $tahunAjaranLama->id,
            'hari' => 'Senin',
            'jam_ke' => 1,
        ]);

        foreach ([
            ['2025-11-03', 'Hadir'],
            ['2025-11-10', 'Hadir'],
            ['2025-11-17', 'Dispen'],
            ['2025-11-24', 'Sakit'],
        ] as [$tanggal, $status]) {
            Absensi::create([
                'murid_id' => $murid->id,
                'jadwal_id' => $jadwalRiwayat->id,
                'tanggal' => $tanggal,
                'status' => $status,
                'dicatat_oleh' => $guru->id,
            ]);
        }

        Absensi::create([
            'murid_id' => $murid->id,
            'jadwal_id' => $jadwalKelasLain->id,
            'tanggal' => '2025-11-04',
            'status' => 'Alpha',
            'dicatat_oleh' => $guru->id,
        ]);
        Absensi::create([
            'murid_id' => $murid->id,
            'jadwal_id' => $jadwalPeriodeLama->id,
            'tanggal' => '2025-03-03',
            'status' => 'Izin',
            'dicatat_oleh' => $guru->id,
        ]);

        return compact('piket', 'guru', 'murid', 'kelasRiwayat', 'tahunAjaran');
    }
}
