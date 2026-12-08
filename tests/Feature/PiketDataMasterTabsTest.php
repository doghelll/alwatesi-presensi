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
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class PiketDataMasterTabsTest extends TestCase
{
    use RefreshDatabase;

    private Guru $piket;

    private Kelas $kelas;

    private TahunAjaran $ta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->piket = Guru::factory()->piket()->create(['harus_ganti_password' => false]);
        $this->kelas = Kelas::create(['nama_kelas' => 'X IPA 1', 'tingkat' => '10', 'status' => 'aktif']);
        $this->ta = TahunAjaran::create(['nama' => '2026/2027 Ganjil', 'tanggal_mulai' => '2026-07-15', 'tanggal_selesai' => '2026-12-20', 'aktif' => true]);
        foreach (range(1, 8) as $jam) {
            JamPelajaran::create(['jam_ke' => $jam, 'jam_mulai' => sprintf('%02d:00:00', 6 + $jam), 'jam_selesai' => sprintf('%02d:45:00', 6 + $jam)]);
        }
    }

    private function murid(string $nis, string $nama, ?Kelas $kelas = null, int $absen = 1, string $status = 'aktif'): Murid
    {
        return Murid::create([
            'nis' => $nis, 'nama' => $nama, 'jenis_kelamin' => 'L', 'nomor_absen' => $absen,
            'nama_wali' => 'Wali '.$nama, 'kelas_id' => ($kelas ?? $this->kelas)->id, 'status' => $status,
        ]);
    }

    private function mapel(string $kode = 'MAT', string $nama = 'Matematika'): MataPelajaran
    {
        return MataPelajaran::create(['kode_mapel' => $kode, 'nama_mapel' => $nama, 'status' => 'aktif']);
    }

    private function jadwal(Kelas $kelas, Guru $guru, MataPelajaran $mapel, string $hari = 'Senin', int $jam = 1): Jadwal
    {
        return Jadwal::create([
            'kelas_id' => $kelas->id, 'guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $this->ta->id, 'hari' => $hari, 'jam_ke' => $jam,
        ]);
    }

    public function test_tab_murid_searches_filters_and_shows_counts(): void
    {
        $this->murid('10241', 'Dimas Pratama');
        $this->murid('10242', 'Alya Putri', null, 2);
        $this->murid('10243', 'Bagas Nonaktif', null, 3, 'nonaktif');

        $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'murid', 'q' => 'Dimas']))
            ->assertOk()->assertSee('Dimas Pratama')->assertDontSee('Alya Putri');

        $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'murid', 'status' => 'nonaktif']))
            ->assertSee('Bagas Nonaktif')->assertDontSee('Dimas Pratama');
    }

    public function test_murid_data_master_pagination_shows_arrows_without_duplicate_text_buttons(): void
    {
        foreach (range(1, 11) as $number) {
            $this->murid((string) (10240 + $number), 'Murid '.$number, null, $number);
        }

        $response = $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'murid']));

        $response->assertOk()
            ->assertSee('aria-label="Sebelumnya"', false)
            ->assertSee('aria-label="Selanjutnya"', false)
            ->assertSee('&lsaquo;', false)
            ->assertSee('&rsaquo;', false)
            ->assertSee('Showing')
            ->assertSee('results')
            ->assertDontSee('>Sebelumnya</a>', false)
            ->assertDontSee('>Selanjutnya</a>', false);
    }

    public function test_piket_can_add_edit_and_deactivate_murid_without_deleting(): void
    {
        $waliKelas = Guru::factory()->guru()->create([
            'nama' => 'Wali Kelas X IPA 1',
        ]);
        $this->kelas->update(['wali_kelas_id' => $waliKelas->id]);

        $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'murid']))
            ->assertOk()
            ->assertDontSee('name="nama_wali"', false)
            ->assertDontSee('id="createMuridModal_absen"', false);

        $this->actingAs($this->piket)->post(route('piket.master.murid.store'), [
            'nis' => '20001', 'nama' => 'Murid Baru', 'kelas_id' => $this->kelas->id, 'jenis_kelamin' => 'P',
            'no_hp_wali' => '0812-3456-7890',
        ])->assertRedirect(route('piket.master', ['tab' => 'murid']));

        $murid = Murid::where('nis', '20001')->firstOrFail();
        $this->assertSame(1, $murid->nomor_absen, 'nomor absen otomatis');
        $this->assertSame('6281234567890', $murid->no_hp_wali);
        $this->assertSame($waliKelas->nama, $murid->nama_wali);

        $this->actingAs($this->piket)->put(route('piket.master.murid.update', $murid), [
            'nis' => '20001', 'nama' => 'Murid Diubah', 'kelas_id' => $this->kelas->id, 'jenis_kelamin' => 'P', 'nama_wali' => 'Ibu Baru',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('murid', ['id' => $murid->id, 'nama' => 'Murid Diubah', 'nomor_absen' => 1]);

        $this->actingAs($this->piket)->patch(route('piket.master.murid.status', $murid));
        $this->assertDatabaseHas('murid', ['id' => $murid->id, 'status' => 'nonaktif']);
    }

    public function test_piket_can_add_student_to_class_without_a_homeroom_teacher(): void
    {
        $this->actingAs($this->piket)->post(route('piket.master.murid.store'), [
            'nis' => '20002',
            'nama' => 'Murid Tanpa Wali Kelas',
            'kelas_id' => $this->kelas->id,
            'jenis_kelamin' => 'L',
        ])->assertRedirect(route('piket.master', ['tab' => 'murid']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('murid', [
            'nis' => '20002',
            'nama_wali' => null,
        ]);
    }

    public function test_murid_nis_and_nomor_absen_must_be_unique(): void
    {
        $this->murid('111', 'Pertama');

        $this->actingAs($this->piket)->post(route('piket.master.murid.store'), [
            'nis' => '111', 'nama' => 'Kembar', 'kelas_id' => $this->kelas->id, 'jenis_kelamin' => 'L', 'nama_wali' => 'W', 'nomor_absen' => 1,
        ])->assertSessionHasErrors(['nis', 'nomor_absen']);
    }

    public function test_piket_can_create_and_activate_a_year_while_preserving_old_schedules(): void
    {
        $guru = Guru::factory()->guru()->create();
        $jadwalLama = $this->jadwal($this->kelas, $guru, $this->mapel());

        $this->actingAs($this->piket)->post(route('piket.master.tahun-ajaran.store'), [
            'nama' => '2027/2028 Ganjil',
            'tanggal_mulai' => '2027-07-01',
            'tanggal_selesai' => '2027-12-31',
        ])->assertRedirect(route('piket.master', ['tab' => 'tahun-ajaran']))
            ->assertSessionHasNoErrors();

        $tahunAjaranBaru = TahunAjaran::query()->where('nama', '2027/2028 Ganjil')->firstOrFail();
        $this->assertDatabaseHas('tahun_ajaran', [
            'id' => $tahunAjaranBaru->id,
            'aktif' => false,
        ]);

        $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'tahun-ajaran']))
            ->assertOk()
            ->assertSee('2027/2028 Ganjil')
            ->assertSee('Aktifkan');

        $this->actingAs($this->piket)->patch(route('piket.master.tahun-ajaran.activate', $tahunAjaranBaru))
            ->assertRedirect(route('piket.master', ['tab' => 'tahun-ajaran']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tahun_ajaran', ['id' => $this->ta->id, 'aktif' => false]);
        $this->assertDatabaseHas('tahun_ajaran', ['id' => $tahunAjaranBaru->id, 'aktif' => true]);
        $this->assertSame(1, TahunAjaran::query()->where('aktif', true)->count());
        $this->assertModelExists($jadwalLama);
    }

    public function test_tahun_ajaran_rejects_an_end_date_before_its_start_date(): void
    {
        $this->actingAs($this->piket)->post(route('piket.master.tahun-ajaran.store'), [
            'nama' => 'Periode Tidak Valid',
            'tanggal_mulai' => '2027-07-01',
            'tanggal_selesai' => '2027-06-30',
        ])->assertSessionHasErrors([
            'tanggal_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);

        $this->assertDatabaseMissing('tahun_ajaran', ['nama' => 'Periode Tidak Valid']);
    }

    public function test_teacher_cannot_manage_academic_years(): void
    {
        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);

        $this->actingAs($guru)->get(route('piket.master', ['tab' => 'tahun-ajaran']))->assertForbidden();
        $this->actingAs($guru)->post(route('piket.master.tahun-ajaran.store'), [
            'nama' => '2027/2028 Ganjil',
            'tanggal_mulai' => '2027-07-01',
            'tanggal_selesai' => '2027-12-31',
        ])->assertForbidden();

        $this->assertDatabaseMissing('tahun_ajaran', ['nama' => '2027/2028 Ganjil']);
    }

    public function test_import_csv_adds_updates_and_reports_bad_rows(): void
    {
        $this->murid('10241', 'Nama Lama');
        $csv = "nis;nama;kelas;jenis_kelamin;nomor_absen;nama_wali;no_hp_wali\n"
            ."10241;Nama Baru;X IPA 1;L;1;Bpk. A;081111111111\n"
            ."10242;Murid Dua;X IPA 1;Perempuan;;Ibu B;\n"
            ."10243;Salah Kelas;XII XYZ;L;;Bpk. C;\n";

        $response = $this->actingAs($this->piket)->post(route('piket.master.murid.import'), [
            'file' => UploadedFile::fake()->createWithContent('murid.csv', $csv),
        ]);

        $response->assertRedirect(route('piket.master', ['tab' => 'murid']))->assertSessionHas('warning');
        $this->assertDatabaseHas('murid', ['nis' => '10241', 'nama' => 'Nama Baru']);
        $this->assertDatabaseHas('murid', ['nis' => '10242', 'jenis_kelamin' => 'P', 'nomor_absen' => 2]);
        $this->assertDatabaseMissing('murid', ['nis' => '10243']);
        $this->assertStringContainsString('1 murid ditambahkan, 1 diperbarui, 1 baris dilewati', session('warning'));
    }

    public function test_tab_mapel_has_no_teacher_column_and_manages_status(): void
    {
        $this->mapel('MAT-10', 'Matematika');

        $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'mapel']))
            ->assertOk()->assertSee('MAT-10')->assertDontSee('Guru Pengampu');

        $this->actingAs($this->piket)->post(route('piket.master.mapel.store'), ['kode_mapel' => ' bin-10 ', 'nama_mapel' => 'Bahasa Indonesia'])
            ->assertSessionHasNoErrors();
        $mapel = MataPelajaran::where('kode_mapel', 'BIN-10')->firstOrFail();

        $this->actingAs($this->piket)->post(route('piket.master.mapel.store'), ['kode_mapel' => 'BIN-10', 'nama_mapel' => 'Dobel'])
            ->assertSessionHasErrors('kode_mapel');

        $this->actingAs($this->piket)->patch(route('piket.master.mapel.status', $mapel));
        $this->assertDatabaseHas('mata_pelajaran', ['id' => $mapel->id, 'status' => 'nonaktif']);
    }

    public function test_jadwal_grid_per_kelas_and_per_guru_flags_teacher_conflicts(): void
    {
        $guru = Guru::factory()->guru()->create(['nama' => 'Dedi Kurniawan']);
        $kelas2 = Kelas::create(['nama_kelas' => 'X IPA 2', 'tingkat' => '10', 'status' => 'aktif']);
        $fisika = $this->mapel('FIS', 'Fisika');
        $this->jadwal($this->kelas, $guru, $fisika, 'Jumat', 3);
        $this->jadwal($kelas2, $guru, $fisika, 'Jumat', 3);

        $perKelas = $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'jadwal', 'mode' => 'kelas', 'target' => $this->kelas->id]));
        $perKelas->assertOk()->assertSee('Fisika')->assertSee('Dedi Kurniawan')->assertSee('Bentrok')->assertSee('Jam ke-8');

        $perGuru = $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'jadwal', 'mode' => 'guru', 'target' => $guru->id]));
        $perGuru->assertOk()->assertSee('X IPA 1')->assertSee('X IPA 2')->assertSee('Bentrok');
    }

    public function test_store_jadwal_rejects_duplicate_class_slot_but_only_warns_on_teacher_conflict(): void
    {
        $guru = Guru::factory()->guru()->create();
        $kelas2 = Kelas::create(['nama_kelas' => 'X IPA 2', 'tingkat' => '10', 'status' => 'aktif']);
        $mat = $this->mapel();
        $this->jadwal($this->kelas, $guru, $mat, 'Senin', 1);

        $payload = fn (Kelas $k) => ['kelas_id' => $k->id, 'guru_id' => $guru->id, 'mata_pelajaran_id' => $mat->id, 'hari' => 'Senin', 'jam_ke' => 1];

        $this->actingAs($this->piket)->post(route('piket.master.jadwal.store'), $payload($this->kelas))->assertSessionHasErrors('jam_ke');

        $this->actingAs($this->piket)->post(route('piket.master.jadwal.store'), $payload($kelas2))->assertSessionHas('warning');
        $this->assertSame(2, Jadwal::count());
    }

    public function test_jadwal_with_absensi_locks_slot_and_cannot_be_deleted(): void
    {
        $guru = Guru::factory()->guru()->create();
        $guru2 = Guru::factory()->guru()->create();
        $mat = $this->mapel();
        $jadwal = $this->jadwal($this->kelas, $guru, $mat, 'Senin', 1);
        $murid = $this->murid('1', 'A');
        Absensi::create(['murid_id' => $murid->id, 'jadwal_id' => $jadwal->id, 'tanggal' => '2026-08-03', 'status' => 'Hadir', 'dicatat_oleh' => $guru->id]);

        $this->actingAs($this->piket)->put(route('piket.master.jadwal.update', $jadwal), [
            'kelas_id' => $this->kelas->id, 'guru_id' => $guru2->id, 'mata_pelajaran_id' => $mat->id, 'hari' => 'Selasa', 'jam_ke' => 5,
        ])->assertSessionHasNoErrors();

        $jadwal->refresh();
        $this->assertSame($guru2->id, $jadwal->guru_id);
        $this->assertSame('Senin', $jadwal->hari);
        $this->assertSame(1, $jadwal->jam_ke);

        $this->actingAs($this->piket)->delete(route('piket.master.jadwal.destroy', $jadwal))->assertSessionHas('error');
        $this->assertDatabaseHas('jadwal', ['id' => $jadwal->id]);
    }

    public function test_guru_pengganti_rules(): void
    {
        $guru = Guru::factory()->guru()->create();
        $pengganti = Guru::factory()->guru()->create();
        $sibuk = Guru::factory()->guru()->create();
        $kelas2 = Kelas::create(['nama_kelas' => 'X IPA 2', 'tingkat' => '10', 'status' => 'aktif']);
        $mat = $this->mapel();
        $jadwal = $this->jadwal($this->kelas, $guru, $mat, 'Senin', 1);
        $this->jadwal($kelas2, $sibuk, $mat, 'Senin', 1);

        $senin = now()->next('Monday')->toDateString();
        $selasa = now()->next('Tuesday')->toDateString();
        $url = route('piket.master.jadwal.pengganti.store', $jadwal);

        $this->actingAs($this->piket)->post($url, ['tanggal' => $selasa, 'guru_pengganti_id' => $pengganti->id])->assertSessionHasErrors('tanggal');
        $this->actingAs($this->piket)->post($url, ['tanggal' => $senin, 'guru_pengganti_id' => $guru->id])->assertSessionHasErrors('guru_pengganti_id');
        $this->actingAs($this->piket)->post($url, ['tanggal' => $senin, 'guru_pengganti_id' => $sibuk->id])->assertSessionHasErrors('guru_pengganti_id');

        $this->actingAs($this->piket)->post($url, ['tanggal' => $senin, 'guru_pengganti_id' => $pengganti->id, 'alasan' => 'Sakit'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('jadwal_pengganti', ['jadwal_id' => $jadwal->id, 'guru_pengganti_id' => $pengganti->id]);

        $this->actingAs($this->piket)->post($url, ['tanggal' => $senin, 'guru_pengganti_id' => $pengganti->id])->assertSessionHasErrors('tanggal');
    }

    public function test_guru_cannot_open_new_master_routes(): void
    {
        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);

        $this->actingAs($guru)->get(route('piket.master', ['tab' => 'murid']))->assertForbidden();
        $this->actingAs($guru)->post(route('piket.master.mapel.store'), [])->assertForbidden();
        $this->actingAs($guru)->get(route('piket.export'))->assertForbidden();
    }

    public function test_export_jadwal_excel_includes_schedule_data_and_saturday(): void
    {
        $guru = Guru::factory()->guru()->create(['nama' => 'Rina Kurniasih, S.Pd.']);
        $matematika = $this->mapel('MAT', 'Matematika');
        $fisika = $this->mapel('FIS', 'Fisika');
        $nonAktif = Kelas::create(['nama_kelas' => 'X NONAKTIF', 'tingkat' => '10', 'status' => 'nonaktif']);

        Jadwal::create([
            'kelas_id' => $this->kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $matematika->id,
            'tahun_ajaran_id' => $this->ta->id,
            'hari' => 'Senin',
            'jam_ke' => 1,
            'ruang' => 'R. 101',
        ]);
        Jadwal::create([
            'kelas_id' => $this->kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $fisika->id,
            'tahun_ajaran_id' => $this->ta->id,
            'hari' => 'Sabtu',
            'jam_ke' => 3,
            'ruang' => 'Lab Fisika',
        ]);
        Jadwal::create([
            'kelas_id' => $nonAktif->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $matematika->id,
            'tahun_ajaran_id' => $this->ta->id,
            'hari' => 'Senin',
            'jam_ke' => 2,
            'ruang' => 'R. 999',
        ]);

        $response = $this->actingAs($this->piket)->get(route('piket.master.jadwal.export'));

        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'jadwal_xlsx');
        file_put_contents($path, $response->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml') ?: '';
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('X IPA 1', $sharedStrings);
        $this->assertStringNotContainsString('X NONAKTIF', $sharedStrings);
        $this->assertStringContainsString('SENIN', $sharedStrings);
        $this->assertStringContainsString('SABTU', $sharedStrings);
        $this->assertStringContainsString('R. 101', $sharedStrings);
        $this->assertStringContainsString('Matematika', $sharedStrings);
        $this->assertStringContainsString('Rina Kurniasih, S.Pd.', $sharedStrings);
        $this->assertStringContainsString('Lab Fisika', $sharedStrings);
        $this->assertStringContainsString('Fisika', $sharedStrings);
    }

    public function test_jadwal_master_excludes_and_rejects_guru_piket(): void
    {
        $guru = Guru::factory()->guru()->create(['nama' => 'Guru Mengajar']);
        $piketLain = Guru::factory()->piket()->create(['nama' => 'Guru Piket Lain']);
        $mat = $this->mapel();
        $jadwal = $this->jadwal($this->kelas, $guru, $mat, 'Senin', 1);

        $this->actingAs($this->piket)->get(route('piket.master', ['tab' => 'jadwal']))
            ->assertOk()
            ->assertViewHas('daftarGuruAktif', fn ($daftar) => $daftar->contains('id', $guru->id) && ! $daftar->contains('id', $piketLain->id));

        $this->actingAs($this->piket)->post(route('piket.master.jadwal.store'), [
            'kelas_id' => $this->kelas->id,
            'guru_id' => $piketLain->id,
            'mata_pelajaran_id' => $mat->id,
            'hari' => 'Selasa',
            'jam_ke' => 1,
        ])->assertSessionHasErrors('guru_id');

        $this->actingAs($this->piket)->put(route('piket.master.jadwal.update', $jadwal), [
            'kelas_id' => $this->kelas->id,
            'guru_id' => $piketLain->id,
            'mata_pelajaran_id' => $mat->id,
            'hari' => 'Senin',
            'jam_ke' => 1,
        ])->assertSessionHasErrors('guru_id');

        $this->actingAs($this->piket)->post(route('piket.master.jadwal.pengganti.store', $jadwal), [
            'tanggal' => now()->next('Monday')->toDateString(),
            'guru_pengganti_id' => $piketLain->id,
        ])->assertSessionHasErrors('guru_pengganti_id');
    }
}
