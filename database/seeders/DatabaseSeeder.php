<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeder ini berjalan di semua environment (lookup data)
        $this->call(JamPelajaranSeeder::class);

        // Seeder ini hanya berjalan di local development
        $this->call(DevSeeder::class);
    }
}
