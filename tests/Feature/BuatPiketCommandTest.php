<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuatPiketCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_piket_teacher_via_artisan_command(): void
    {
        $this->artisan('presensi:buat-piket')
            ->expectsQuestion('Nama Lengkap (beserta gelar jika ada)', 'Drs. Bambang Sudarsono')
            ->expectsQuestion('Username', 'bambang_piket')
            ->expectsQuestion('NUPTK (opsional, tekan enter jika tidak ada)', '1122334455667788')
            ->expectsQuestion('Password Sementara (minimal 8 karakter)', 'piket12345')
            ->expectsQuestion('Konfirmasi Password', 'piket12345')
            ->assertSuccessful();

        $this->assertDatabaseHas('guru', [
            'username' => 'bambang_piket',
            'peran' => 'guru_piket',
            'status' => 'aktif',
            'harus_ganti_password' => 1,
            'nuptk' => '1122334455667788',
        ]);
    }
}
