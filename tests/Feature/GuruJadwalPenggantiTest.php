<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JadwalPengganti;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruJadwalPenggantiTest extends TestCase
{
    use RefreshDatabase;

    public function test_replacement_teacher_sees_replacement_context_on_dashboard_and_attendance_page(): void
    {
        $this->travelTo('2026-12-03 08:00:00');

        $guruAsli = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruPengganti = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $jadwal = $this->createSchedule($guruAsli);

        $pengganti = JadwalPengganti::create([
            'jadwal_id' => $jadwal->id,
            'tanggal' => now()->toDateString(),
            'guru_pengganti_id' => $guruPengganti->id,
            'alasan' => 'Guru asli mengikuti pelatihan',
        ]);

        $this->assertSame('2026-12-03', $pengganti->tanggal->toDateString());
        $this->assertSame('Kamis', $jadwal->hari);
        $this->assertTrue(JadwalPengganti::whereDate('tanggal', now()->toDateString())->where('guru_pengganti_id', $guruPengganti->id)->exists());

        $dashboard = $this->actingAs($guruPengganti)->get(route('guru.dashboard'));
        $presensi = $this->actingAs($guruPengganti)->get(route('guru.presensi.create', $jadwal));

        $dashboard->assertOk()
            ->assertViewHas('jadwal', fn ($jadwalList) => $jadwalList->contains('id', $jadwal->id))
            ->assertSee('Pengganti')
            ->assertSee('Menggantikan '.$guruAsli->nama)
            ->assertSee('Guru asli mengikuti pelatihan');
        $presensi->assertOk()
            ->assertSee('Menggantikan '.$guruAsli->nama);
    }

    public function test_original_teacher_cannot_open_replaced_schedule_on_replacement_date(): void
    {
        $this->travelTo('2026-12-03 08:00:00');

        $guruAsli = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $guruPengganti = Guru::factory()->guru()->create(['harus_ganti_password' => false]);
        $jadwal = $this->createSchedule($guruAsli);

        JadwalPengganti::create([
            'jadwal_id' => $jadwal->id,
            'tanggal' => now()->toDateString(),
            'guru_pengganti_id' => $guruPengganti->id,
            'alasan' => 'Guru asli izin',
        ]);

        $this->actingAs($guruAsli)
            ->get(route('guru.presensi.create', $jadwal))
            ->assertForbidden();
    }

    private function createSchedule(Guru $guru): Jadwal
    {
        $tahunAjaran = TahunAjaran::create([
            'nama' => '2026/2027 Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'aktif' => true,
        ]);
        $kelas = Kelas::create([
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'status' => 'aktif',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika',
            'status' => 'aktif',
        ]);
        JamPelajaran::create([
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ]);

        return Jadwal::create([
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'hari' => 'Kamis',
            'jam_ke' => 1,
        ]);
    }
}
