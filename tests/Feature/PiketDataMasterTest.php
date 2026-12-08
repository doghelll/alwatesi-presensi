<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Murid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PiketDataMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_piket_can_search_classes_and_see_active_student_counts(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $waliKelas = Guru::factory()->guru()->create();
        $kelas = $this->createKelas('X IPA 1', $waliKelas);
        $kelasLain = $this->createKelas('X IPA 2');

        Murid::create([
            'nis' => '101',
            'nama' => 'Murid Aktif 1',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali 1',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);
        Murid::create([
            'nis' => '102',
            'nama' => 'Murid Aktif 2',
            'jenis_kelamin' => 'P',
            'nomor_absen' => 2,
            'nama_wali' => 'Wali 2',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);
        Murid::create([
            'nis' => '103',
            'nama' => 'Murid Nonaktif',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 3,
            'nama_wali' => 'Wali 3',
            'kelas_id' => $kelas->id,
            'status' => 'nonaktif',
        ]);

        $response = $this->actingAs($piket)->get(route('piket.master', [
            'tab' => 'kelas',
            'q' => 'X IPA 1',
        ]));

        $response->assertOk()
            ->assertViewIs('piket.data-master')
            ->assertSee('X IPA 1')
            ->assertSee('2 murid')
            ->assertDontSee('X IPA 2')
            ->assertSee($waliKelas->nama);
    }

    public function test_piket_can_create_a_class_with_an_active_teacher_as_homeroom_teacher(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $waliKelas = Guru::factory()->guru()->create();

        $response = $this->actingAs($piket)->post(route('piket.master.kelas.store'), [
            'nama_kelas' => 'XII IPA 1',
            'tingkat' => '12',
            'wali_kelas_id' => $waliKelas->id,
        ]);

        $response->assertRedirect(route('piket.master', ['tab' => 'kelas']))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => 'XII IPA 1',
            'tingkat' => '12',
            'wali_kelas_id' => $waliKelas->id,
            'status' => 'aktif',
        ]);
    }

    public function test_class_creation_rejects_an_invalid_homeroom_teacher(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);

        $response = $this->actingAs($piket)->post(route('piket.master.kelas.store'), [
            'nama_kelas' => 'XII IPA 1',
            'tingkat' => '12',
            'wali_kelas_id' => 999,
        ]);

        $response->assertSessionHasErrors(['wali_kelas_id']);
        $this->assertDatabaseMissing('kelas', ['nama_kelas' => 'XII IPA 1']);
    }

    public function test_homeroom_teacher_options_and_validation_exclude_duty_teachers(): void
    {
        $piket = Guru::factory()->piket()->create([
            'nama' => 'Petugas Piket Saja',
            'harus_ganti_password' => false,
        ]);
        $guru = Guru::factory()->guru()->create([
            'nama' => 'Guru Pengajar Aktif',
        ]);
        $kelas = $this->createKelas('X IPA 1');

        $this->actingAs($piket)->get(route('piket.master', ['tab' => 'kelas']))
            ->assertOk()
            ->assertViewHas('daftarWaliKelas', fn ($daftar) => $daftar->contains('id', $guru->id) && ! $daftar->contains('id', $piket->id));

        $this->actingAs($piket)->post(route('piket.master.kelas.store'), [
            'nama_kelas' => 'XII IPA 2',
            'tingkat' => '12',
            'wali_kelas_id' => $piket->id,
        ])->assertSessionHasErrors(['wali_kelas_id']);

        $this->actingAs($piket)->put(route('piket.master.kelas.update', $kelas), [
            'nama_kelas' => 'X IPA 1',
            'tingkat' => '10',
            'wali_kelas_id' => $piket->id,
        ])->assertSessionHasErrors(['wali_kelas_id']);
    }

    public function test_piket_can_update_class_details_without_changing_its_status(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $waliKelas = Guru::factory()->guru()->create();
        $kelas = $this->createKelas('X IPA 1');
        $kelas->update(['status' => 'nonaktif']);

        $response = $this->actingAs($piket)->put(route('piket.master.kelas.update', $kelas), [
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => '11',
            'wali_kelas_id' => $waliKelas->id,
        ]);

        $response->assertRedirect(route('piket.master', ['tab' => 'kelas']))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => '11',
            'wali_kelas_id' => $waliKelas->id,
            'status' => 'nonaktif',
        ]);
    }

    public function test_deactivating_a_class_preserves_its_student_records(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $kelas = $this->createKelas('X IPA 1');
        $murid = Murid::create([
            'nis' => '101',
            'nama' => 'Murid Riwayat',
            'jenis_kelamin' => 'L',
            'nomor_absen' => 1,
            'nama_wali' => 'Wali Murid',
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($piket)->patch(route('piket.master.kelas.status', $kelas));

        $response->assertRedirect(route('piket.master', ['tab' => 'kelas']))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'status' => 'nonaktif',
        ]);
        $this->assertModelExists($murid);
    }

    public function test_piket_can_reactivate_a_nonactive_class(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $kelas = $this->createKelas('X IPA 1');
        $kelas->update(['status' => 'nonaktif']);

        $response = $this->actingAs($piket)->patch(route('piket.master.kelas.status', $kelas));

        $response->assertRedirect(route('piket.master', ['tab' => 'kelas']))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'status' => 'aktif',
        ]);
    }

    public function test_teacher_cannot_manage_master_classes(): void
    {
        $guru = Guru::factory()->guru()->create([
            'harus_ganti_password' => false,
        ]);

        $this->actingAs($guru)
            ->get(route('piket.master'))
            ->assertForbidden();
    }

    public function test_piket_creating_updating_and_toggling_student_writes_audit_log(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);
        $kelas = $this->createKelas('X IPA 1');

        $this->actingAs($piket)->post(route('piket.master.murid.store'), [
            'nis' => '10999',
            'nama' => 'Budi Santoso',
            'kelas_id' => $kelas->id,
            'jenis_kelamin' => 'L',
        ])->assertRedirect(route('piket.master', ['tab' => 'murid']));

        $murid = Murid::where('nis', '10999')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'guru_id' => $piket->id,
            'kategori' => 'data_master',
            'aksi' => 'buat',
            'target_type' => Murid::class,
            'target_id' => $murid->id,
        ]);

        $this->actingAs($piket)->put(route('piket.master.murid.update', $murid), [
            'nis' => '10999',
            'nama' => 'Budi Santoso Edit',
            'kelas_id' => $kelas->id,
            'jenis_kelamin' => 'L',
        ])->assertRedirect(route('piket.master', ['tab' => 'murid']));

        $this->assertDatabaseHas('audit_logs', [
            'guru_id' => $piket->id,
            'kategori' => 'data_master',
            'aksi' => 'ubah',
            'target_type' => Murid::class,
            'target_id' => $murid->id,
        ]);

        $this->actingAs($piket)->patch(route('piket.master.murid.status', $murid))
            ->assertRedirect(route('piket.master', ['tab' => 'murid']));

        $this->assertDatabaseHas('audit_logs', [
            'guru_id' => $piket->id,
            'kategori' => 'data_master',
            'aksi' => 'nonaktifkan',
            'target_type' => Murid::class,
            'target_id' => $murid->id,
        ]);

        $this->assertSame(3, AuditLog::where('target_type', Murid::class)->where('target_id', $murid->id)->count());
    }

    private function createKelas(string $namaKelas, ?Guru $waliKelas = null): Kelas
    {
        return Kelas::create([
            'nama_kelas' => $namaKelas,
            'tingkat' => '10',
            'wali_kelas_id' => $waliKelas?->id,
            'status' => 'aktif',
        ]);
    }
}
