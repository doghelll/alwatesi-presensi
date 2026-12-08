<?php

namespace Database\Seeders;

use App\Models\JamPelajaran;
use Illuminate\Database\Seeder;

class JamPelajaranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jamList = [
            ['jam_ke' => 1, 'jam_mulai' => '07:00:00', 'jam_selesai' => '07:45:00'],
            ['jam_ke' => 2, 'jam_mulai' => '07:45:00', 'jam_selesai' => '08:30:00'],
            ['jam_ke' => 3, 'jam_mulai' => '08:30:00', 'jam_selesai' => '09:15:00'],
            ['jam_ke' => 4, 'jam_mulai' => '09:30:00', 'jam_selesai' => '10:15:00'], // setelah istirahat 1
            ['jam_ke' => 5, 'jam_mulai' => '10:15:00', 'jam_selesai' => '11:00:00'],
            ['jam_ke' => 6, 'jam_mulai' => '11:00:00', 'jam_selesai' => '11:45:00'],
            ['jam_ke' => 7, 'jam_mulai' => '12:30:00', 'jam_selesai' => '13:15:00'], // setelah istirahat/dzuhur
            ['jam_ke' => 8, 'jam_mulai' => '13:15:00', 'jam_selesai' => '14:00:00'],
        ];

        foreach ($jamList as $jam) {
            JamPelajaran::updateOrCreate(
                ['jam_ke' => $jam['jam_ke']],
                ['jam_mulai' => $jam['jam_mulai'], 'jam_selesai' => $jam['jam_selesai']]
            );
        }
    }
}
