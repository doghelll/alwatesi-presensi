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

class WaliKelasCatatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_kelas_can_view_notes_from_other_teachers_for_their_class(): void
    {
        $wali = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruPengajar = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $kelasWali = Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $wali->id,
            'status' => 'aktif',
        ]);
        $kelasLain = Kelas::create([
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => '11',
            'wali_kelas_id' => $guruPengajar->id,
            'status' => 'aktif',
        ]);
        $muridWali = Murid::create([
            'nis' => '10001',
            'nama' => 'Alya Putri',
            'jenis_kelamin' => 'P',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali Alya',
            'kelas_id' => $kelasWali->id,
            'status' => 'aktif',
        ]);
        $muridLain = Murid::create([
            'nis' => '20001',
            'nama' => 'Bima Putra',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali Bima',
            'kelas_id' => $kelasLain->id,
            'status' => 'aktif',
        ]);
        $context = $this->createSchedule($guruPengajar, $kelasWali);
        $scheduleLain = $this->createSchedule($guruPengajar, $kelasLain, 'BIO', 'Biologi', 2);

        Absensi::create([
            'murid_id' => $muridWali->id,
            'jadwal_id' => $context->id,
            'tanggal' => now()->format('Y-m-d'),
            'status' => 'Alpha',
            'catatan' => 'Tidak hadir tanpa keterangan',
            'dicatat_oleh' => $guruPengajar->id,
        ]);
        Absensi::create([
            'murid_id' => $muridLain->id,
            'jadwal_id' => $scheduleLain->id,
            'tanggal' => now()->format('Y-m-d'),
            'status' => 'Alpha',
            'catatan' => 'Catatan kelas lain',
            'dicatat_oleh' => $guruPengajar->id,
        ]);

        $response = $this->actingAs($wali)->get(route('guru.wali-kelas'));

        $response->assertOk()
            ->assertViewIs('guru.wali-kelas')
            ->assertSee('Alya Putri')
            ->assertSee('Tidak hadir tanpa keterangan')
            ->assertDontSee('Bima Putra')
            ->assertDontSee('Catatan kelas lain');
    }

    public function test_teacher_without_active_homeroom_class_is_forbidden(): void
    {
        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);

        $this->actingAs($guru)
            ->get(route('guru.wali-kelas'))
            ->assertForbidden();
    }

    public function test_wali_kelas_cannot_request_another_teacher_homeroom_class(): void
    {
        $wali = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruLain = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $kelasWali = Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $wali->id,
            'status' => 'aktif',
        ]);
        $kelasLain = Kelas::create([
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => '11',
            'wali_kelas_id' => $guruLain->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($wali)
            ->get(route('guru.wali-kelas', ['kelas_id' => $kelasLain->id]))
            ->assertForbidden();
    }

    public function test_wali_kelas_page_is_read_only(): void
    {
        $wali = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $wali->id,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($wali)->get(route('guru.wali-kelas'));

        $response->assertOk()
            ->assertDontSee('toggle-hubungi');
    }

    public function test_wali_kelas_can_save_follow_up_note_for_a_student_absence(): void
    {
        $wali = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruPengajar = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $kelas = Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $wali->id,
            'status' => 'aktif',
        ]);
        $murid = Murid::create([
            'nis' => '10001',
            'nama' => 'Alya Putri',
            'jenis_kelamin' => 'P',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali Alya',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);
        $jadwal = $this->createSchedule($guruPengajar, $kelas);
        $absensi = Absensi::create([
            'murid_id' => $murid->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => now()->format('Y-m-d'),
            'status' => 'Alpha',
            'catatan' => 'Tidak hadir',
            'dicatat_oleh' => $guruPengajar->id,
        ]);

        $response = $this->actingAs($wali)->post(route('guru.wali-kelas.tindak-lanjut.store', $absensi), [
            'catatan' => 'Murid sudah diberi teguran dan akan dipantau.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('wali_kelas_tindak_lanjuts', [
            'absensi_id' => $absensi->id,
            'wali_kelas_id' => $wali->id,
            'catatan' => 'Murid sudah diberi teguran dan akan dipantau.',
        ]);
    }

    public function test_wali_kelas_cannot_follow_up_absence_from_another_class(): void
    {
        $wali = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruLain = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $kelasWali = Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $wali->id,
            'status' => 'aktif',
        ]);
        $kelasLain = Kelas::create([
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => '11',
            'wali_kelas_id' => $guruLain->id,
            'status' => 'aktif',
        ]);
        $murid = Murid::create([
            'nis' => '20001',
            'nama' => 'Bima Putra',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali Bima',
            'kelas_id' => $kelasLain->id,
            'status' => 'aktif',
        ]);
        $jadwal = $this->createSchedule($guruLain, $kelasLain, 'BIO', 'Biologi', 2);
        $absensi = Absensi::create([
            'murid_id' => $murid->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => now()->format('Y-m-d'),
            'status' => 'Alpha',
            'dicatat_oleh' => $guruLain->id,
        ]);

        $this->actingAs($wali)
            ->post(route('guru.wali-kelas.tindak-lanjut.store', $absensi), ['catatan' => 'Tidak boleh'])
            ->assertForbidden();

        $this->assertDatabaseMissing('wali_kelas_tindak_lanjuts', [
            'absensi_id' => $absensi->id,
            'wali_kelas_id' => $wali->id,
        ]);
    }

    private function createSchedule(Guru $guru, Kelas $kelas, string $code = 'MAT', string $name = 'Matematika', int $period = 1): Jadwal
    {
        $tahunAjaran = TahunAjaran::firstOrCreate([
            'nama' => '2026/2027 Ganjil',
        ], [
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'aktif' => true,
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => $code,
            'nama_mapel' => $name,
            'status' => 'aktif',
        ]);
        JamPelajaran::firstOrCreate([
            'jam_ke' => $period,
        ], [
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ]);

        return Jadwal::create([
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'hari' => 'Senin',
            'jam_ke' => $period,
        ]);
    }
}
