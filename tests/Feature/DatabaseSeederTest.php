<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_run_successfully_and_populate_all_required_phase1_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Jam pelajaran seeded
        $this->assertSame(8, JamPelajaran::count());

        // Guru seeded
        $guru = Guru::where('username', 'guru1')->first();
        $this->assertNotNull($guru);
        $this->assertTrue($guru->isGuru());
        $this->assertSame('aktif', $guru->status);

        $piket = Guru::where('username', 'piket1')->first();
        $this->assertNotNull($piket);
        $this->assertTrue($piket->isPiket());
        $this->assertSame('aktif', $piket->status);

        // Tahun ajaran aktif
        $this->assertSame(1, TahunAjaran::where('aktif', true)->count());

        // Kelas
        $this->assertSame(2, Kelas::count());

        // Murid with normalized phone numbers (starts with 62)
        $murid = Murid::first();
        $this->assertNotNull($murid);
        $this->assertStringStartsWith('62', $murid->no_hp_wali);
        $this->assertContains($murid->jenis_kelamin_label, ['Laki-laki', 'Perempuan']);

        // Jadwal
        $this->assertGreaterThanOrEqual(1, Jadwal::count());
    }
}
