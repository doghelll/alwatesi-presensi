<?php

namespace App\Console\Commands;

use App\Models\Guru;
use Illuminate\Console\Command;

class BuatPiketCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presensi:buat-piket';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membuat akun Guru Piket pertama atau tambahan untuk produksi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== Buat Akun Guru Piket ===');

        $nama = $this->ask('Nama Lengkap (beserta gelar jika ada)');
        while (empty(trim((string) $nama))) {
            $this->error('Nama tidak boleh kosong.');
            $nama = $this->ask('Nama Lengkap');
        }

        $username = $this->ask('Username');
        while (empty(trim((string) $username)) || Guru::where('username', trim((string) $username))->exists()) {
            if (empty(trim((string) $username))) {
                $this->error('Username tidak boleh kosong.');
            } else {
                $this->error('Username sudah digunakan oleh guru lain.');
            }
            $username = $this->ask('Username');
        }

        $nuptk = $this->ask('NUPTK (opsional, tekan enter jika tidak ada)');
        $nuptk = ! empty(trim((string) $nuptk)) ? trim((string) $nuptk) : null;
        if ($nuptk && Guru::where('nuptk', $nuptk)->exists()) {
            $this->error("NUPTK {$nuptk} sudah terdaftar. NUPTK dikosongkan.");
            $nuptk = null;
        }

        $password = $this->secret('Password Sementara (minimal 8 karakter)');
        while (empty($password) || strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');
            $password = $this->secret('Password Sementara (minimal 8 karakter)');
        }

        $konfirmasi = $this->secret('Konfirmasi Password');
        if ($password !== $konfirmasi) {
            $this->error('Konfirmasi password tidak cocok. Pembatalan pembuatan akun.');

            return self::FAILURE;
        }

        $guru = Guru::create([
            'nama' => trim($nama),
            'username' => trim($username),
            'nuptk' => $nuptk,
            'password' => $password, // di-hash otomatis oleh cast 'hashed'
            'peran' => 'guru_piket',
            'status' => 'aktif',
            'harus_ganti_password' => true,
        ]);

        $this->newLine();
        $this->info("Akun Guru Piket '{$guru->nama}' (username: {$guru->username}) berhasil dibuat!");
        $this->comment('Akun ini diwajibkan mengganti password saat pertama kali login.');

        return self::SUCCESS;
    }
}
