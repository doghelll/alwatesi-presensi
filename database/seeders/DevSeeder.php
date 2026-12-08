<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DevSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! App::isLocal()) {
            return;
        }

        $password = 'password';

        // 1. Akun Guru Pengajar (Rina Kurniasih, S.Pd. sesuai Mockup PILIH KELAS V2.jpg)
        $guruRina = Guru::updateOrCreate(
            ['username' => 'rina'],
            [
                'nama' => 'Rina Kurniasih, S.Pd.',
                'nuptk' => '198708142014032001',
                'password' => $password,
                'peran' => 'guru',
                'status' => 'aktif',
                'harus_ganti_password' => false,
            ]
        );

        $guruBudi = Guru::updateOrCreate(
            ['username' => 'guru1'],
            [
                'nama' => 'Budi Hartono, S.Pd.',
                'nuptk' => '198501152010011002',
                'password' => $password,
                'peran' => 'guru',
                'status' => 'aktif',
                'harus_ganti_password' => false,
            ]
        );

        Guru::updateOrCreate(
            ['username' => 'guru2'],
            [
                'nama' => 'Guru Contoh Dua',
                'nuptk' => null,
                'password' => $password,
                'peran' => 'guru',
                'status' => 'aktif',
                'harus_ganti_password' => false,
            ]
        );

        Guru::updateOrCreate(
            ['username' => 'guru3'],
            [
                'nama' => 'Guru Contoh Tiga',
                'nuptk' => null,
                'password' => $password,
                'peran' => 'guru',
                'status' => 'aktif',
                'harus_ganti_password' => false,
            ]
        );

        // 2. Akun Guru Piket
        $piket = Guru::updateOrCreate(
            ['username' => 'piket1'],
            [
                'nama' => 'Siti Rahmawati, M.Pd.',
                'nuptk' => '198205202008012015',
                'password' => $password,
                'peran' => 'guru_piket',
                'status' => 'aktif',
                'harus_ganti_password' => false,
            ]
        );

        Guru::updateOrCreate(
            ['username' => 'piket2'],
            [
                'nama' => 'Andi Setiawan, M.Pd.',
                'nuptk' => '198307152003072010',
                'password' => $password,
                'peran' => 'guru_piket',
                'status' => 'aktif',
                'harus_ganti_password' => false,
            ]
        );

        // 3. Tahun Ajaran Aktif
        $tahunAjaran = TahunAjaran::updateOrCreate(
            ['nama' => '2026/2027 Ganjil'],
            [
                'tanggal_mulai' => '2026-07-15',
                'tanggal_selesai' => '2026-12-20',
                'aktif' => true,
            ]
        );

        // 4. Kelas
        $kelasXIPA1 = Kelas::updateOrCreate(
            ['nama_kelas' => 'X IPA 1'],
            ['tingkat' => '10', 'wali_kelas_id' => $guruRina->id, 'status' => 'aktif']
        );

        $kelasXIPA2 = Kelas::updateOrCreate(
            ['nama_kelas' => 'X IPA 2'],
            ['tingkat' => '10', 'wali_kelas_id' => $guruBudi->id, 'status' => 'aktif']
        );

        $kelasXIIPA1 = Kelas::updateOrCreate(
            ['nama_kelas' => 'XI IPA 1'],
            ['tingkat' => '11', 'wali_kelas_id' => $piket->id, 'status' => 'aktif']
        );

        $kelasXIIPA2 = Kelas::updateOrCreate(
            ['nama_kelas' => 'XI IPA 2'],
            ['tingkat' => '11', 'wali_kelas_id' => $guruBudi->id, 'status' => 'aktif']
        );

        $kelasXIIIPA1 = Kelas::updateOrCreate(
            ['nama_kelas' => 'XII IPA 1'],
            ['tingkat' => '12', 'wali_kelas_id' => $guruRina->id, 'status' => 'aktif']
        );

        // 5. Mata Pelajaran
        $mapelMat = MataPelajaran::updateOrCreate(
            ['kode_mapel' => 'MAT'],
            ['nama_mapel' => 'Matematika', 'status' => 'aktif']
        );

        $mapelMatWajib = MataPelajaran::updateOrCreate(
            ['kode_mapel' => 'MAT-WAJIB'],
            ['nama_mapel' => 'Matematika Wajib', 'status' => 'aktif']
        );

        $mapelMatMinat = MataPelajaran::updateOrCreate(
            ['kode_mapel' => 'MAT-MINAT'],
            ['nama_mapel' => 'Matematika Peminatan', 'status' => 'aktif']
        );

        $mapelFisika = MataPelajaran::updateOrCreate(
            ['kode_mapel' => 'FIS'],
            ['nama_mapel' => 'Fisika', 'status' => 'aktif']
        );

        // 6. Murid untuk Kelas X IPA 1 (Persis sesuai Mockup ABSENSI KELAS.jpg)
        $daftarMuridXIPA1 = [
            ['nis' => '10241', 'nama' => 'Achmad Maulana', 'jk' => 'L', 'wali' => 'Bpk. Maulana', 'hp' => '081234567801'],
            ['nis' => '10242', 'nama' => 'Aisyah Nur Salsabila', 'jk' => 'P', 'wali' => 'Ibu Rahmawati', 'hp' => '081234567802'],
            ['nis' => '10243', 'nama' => 'Bagus Setiawan', 'jk' => 'L', 'wali' => 'Bpk. Setiawan', 'hp' => '081234567803'],
            ['nis' => '10244', 'nama' => 'Citra Dewi Lestari', 'jk' => 'P', 'wali' => 'Ibu Lestari', 'hp' => '081234567804'],
            ['nis' => '10245', 'nama' => 'Daffa Ramadhan', 'jk' => 'L', 'wali' => 'Bpk. Ramadhan', 'hp' => '081234567805'],
            ['nis' => '10246', 'nama' => 'Fathur Rahman', 'jk' => 'L', 'wali' => 'Bpk. Rahman', 'hp' => '081234567806'],
            ['nis' => '10247', 'nama' => 'Gita Amalia', 'jk' => 'P', 'wali' => 'Ibu Amalia', 'hp' => '081234567807'],
            ['nis' => '10248', 'nama' => 'Hendri Saputra', 'jk' => 'L', 'wali' => 'Bpk. Saputra', 'hp' => '081234567808'],
            ['nis' => '10249', 'nama' => 'Indah Permata Sari', 'jk' => 'P', 'wali' => 'Ibu Permata', 'hp' => '081234567809'],
            ['nis' => '10250', 'nama' => 'Kevin Julio', 'jk' => 'L', 'wali' => 'Bpk. Julio', 'hp' => '081234567810'],
            ['nis' => '10251', 'nama' => 'Lestari Rahayu', 'jk' => 'P', 'wali' => 'Ibu Rahayu', 'hp' => '081234567811'],
            ['nis' => '10252', 'nama' => 'Muhammad Rizky', 'jk' => 'L', 'wali' => 'Bpk. Rizky', 'hp' => '081234567812'],
            ['nis' => '10253', 'nama' => 'Nabila Putri', 'jk' => 'P', 'wali' => 'Ibu Putri', 'hp' => '081234567813'],
            ['nis' => '10254', 'nama' => 'Oki Prasetyo', 'jk' => 'L', 'wali' => 'Bpk. Prasetyo', 'hp' => '081234567814'],
            ['nis' => '10255', 'nama' => 'Putri Maharani', 'jk' => 'P', 'wali' => 'Ibu Maharani', 'hp' => '081234567815'],
            ['nis' => '10256', 'nama' => 'Raditya Pratama', 'jk' => 'L', 'wali' => 'Bpk. Pratama', 'hp' => '081234567816'],
            ['nis' => '10257', 'nama' => 'Raka Saputra', 'jk' => 'L', 'wali' => 'Bpk. Saputra', 'hp' => '081234567817'],
            ['nis' => '10258', 'nama' => 'Rendy Kurniawan', 'jk' => 'L', 'wali' => 'Bpk. Kurniawan', 'hp' => '081234567818'],
            ['nis' => '10259', 'nama' => 'Rio Ferdinand', 'jk' => 'L', 'wali' => 'Bpk. Ferdinand', 'hp' => '081234567819'],
            ['nis' => '10260', 'nama' => 'Salsabila Putri', 'jk' => 'P', 'wali' => 'Ibu Salsabila', 'hp' => '081234567820'],
            ['nis' => '10261', 'nama' => 'Siti Aulia Rahma', 'jk' => 'P', 'wali' => 'Ibu Rahma', 'hp' => '081234567821'],
            ['nis' => '10262', 'nama' => 'Surya Darmawan', 'jk' => 'L', 'wali' => 'Bpk. Darmawan', 'hp' => '081234567822'],
            ['nis' => '10263', 'nama' => 'Taufik Hidayat', 'jk' => 'L', 'wali' => 'Bpk. Hidayat', 'hp' => '081234567823'],
            ['nis' => '10264', 'nama' => 'Tiara Andini', 'jk' => 'P', 'wali' => 'Ibu Andini', 'hp' => '081234567824'],
            ['nis' => '10265', 'nama' => 'Vina Panduwinata', 'jk' => 'P', 'wali' => 'Ibu Pandu', 'hp' => '081234567825'],
            ['nis' => '10266', 'nama' => 'Wahyu Hidayat', 'jk' => 'L', 'wali' => 'Bpk. Wahyu', 'hp' => '081234567826'],
            ['nis' => '10267', 'nama' => 'Yoga Pratama', 'jk' => 'L', 'wali' => 'Bpk. Yoga', 'hp' => '081234567827'],
            ['nis' => '10268', 'nama' => 'Yuni Shara', 'jk' => 'P', 'wali' => 'Ibu Shara', 'hp' => '081234567828'],
            ['nis' => '10269', 'nama' => 'Zahra Nurul', 'jk' => 'P', 'wali' => 'Ibu Nurul', 'hp' => '081234567829'],
            ['nis' => '10270', 'nama' => 'Zulfikar Ali', 'jk' => 'L', 'wali' => 'Bpk. Ali', 'hp' => '081234567830'],
        ];

        foreach ($daftarMuridXIPA1 as $index => $data) {
            Murid::updateOrCreate(
                ['nis' => $data['nis']],
                [
                    'nama' => $data['nama'],
                    'jenis_kelamin' => $data['jk'],
                    'nomor_absen' => $index + 1,
                    'nama_wali' => $data['wali'],
                    'no_hp_wali' => $data['hp'],
                    'kelas_id' => $kelasXIPA1->id,
                    'status' => 'aktif',
                ]
            );
        }

        // Murid untuk Kelas X IPA 2 (10 murid contoh)
        for ($i = 1; $i <= 10; $i++) {
            Murid::updateOrCreate(
                ['nis' => '200'.str_pad($i, 2, '0', STR_PAD_LEFT)],
                [
                    'nama' => "Siswa X-IPA-2 No $i",
                    'jenis_kelamin' => $i % 2 === 0 ? 'P' : 'L',
                    'nomor_absen' => $i,
                    'nama_wali' => "Wali Siswa $i",
                    'no_hp_wali' => '0812999000'.str_pad($i, 2, '0', STR_PAD_LEFT),
                    'kelas_id' => $kelasXIPA2->id,
                    'status' => 'aktif',
                ]
            );
        }

        // 7. Jadwal Mengajar untuk Ibu Rina (Sesuai PILIH KELAS V2.jpg)
        // Diinput untuk hari sekolah (Senin - Sabtu)
        $hariSekolah = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $daftarJadwalRina = [
            ['jam_ke' => 1, 'kelas_id' => $kelasXIPA1->id, 'mapel_id' => $mapelMat->id, 'ruang' => 'R. 101'],
            ['jam_ke' => 2, 'kelas_id' => $kelasXIPA2->id, 'mapel_id' => $mapelMat->id, 'ruang' => 'R. 102'],
            ['jam_ke' => 4, 'kelas_id' => $kelasXIIPA1->id, 'mapel_id' => $mapelMatWajib->id, 'ruang' => 'Lab Komputer'],
            ['jam_ke' => 5, 'kelas_id' => $kelasXIIPA2->id, 'mapel_id' => $mapelMatWajib->id, 'ruang' => 'R. 201'],
            ['jam_ke' => 7, 'kelas_id' => $kelasXIIIPA1->id, 'mapel_id' => $mapelMatMinat->id, 'ruang' => 'R. 301'],
        ];

        foreach ($hariSekolah as $hari) {
            foreach ($daftarJadwalRina as $j) {
                Jadwal::updateOrCreate(
                    [
                        'tahun_ajaran_id' => $tahunAjaran->id,
                        'kelas_id' => $j['kelas_id'],
                        'hari' => $hari,
                        'jam_ke' => $j['jam_ke'],
                    ],
                    [
                        'guru_id' => $guruRina->id,
                        'mata_pelajaran_id' => $j['mapel_id'],
                        'ruang' => $j['ruang'],
                    ]
                );
            }
        }

        // Tambah juga jadwal untuk akun guru1 (Budi) agar bisa dites akun lain
        foreach ($hariSekolah as $hari) {
            Jadwal::updateOrCreate(
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'kelas_id' => $kelasXIPA1->id,
                    'hari' => $hari,
                    'jam_ke' => 3,
                ],
                [
                    'guru_id' => $guruBudi->id,
                    'mata_pelajaran_id' => $mapelFisika->id,
                    'ruang' => 'Lab Fisika',
                ]
            );
        }

        // 8. Riwayat Absensi Sampel untuk Ibu Rina (Agar Halaman Riwayat Saya & Dashboard Terisi Realistis)
        $jadwalRina1 = Jadwal::where('guru_id', $guruRina->id)->where('jam_ke', 1)->first();
        $jadwalRina2 = Jadwal::where('guru_id', $guruRina->id)->where('jam_ke', 2)->first();
        $muridList1 = Murid::where('kelas_id', $kelasXIPA1->id)->get();
        $muridList2 = Murid::where('kelas_id', $kelasXIPA2->id)->get();

        for ($d = 0; $d <= 4; $d++) {
            $tgl = now()->subDays($d)->toDateString();

            if ($jadwalRina1 && $muridList1->isNotEmpty()) {
                foreach ($muridList1 as $idx => $m) {
                    $status = 'Hadir';
                    $catatan = null;

                    if ($idx === 3) {
                        $status = 'Sakit';
                        $catatan = 'Demam, surat dokter sudah diterima';
                    } elseif ($idx === 6) {
                        $status = 'Izin';
                        $catatan = 'Keperluan keluarga';
                    } elseif ($idx === 9) {
                        $status = 'Dispen';
                        $catatan = 'Lomba OSN Matematika';
                    } elseif ($idx === 15 && $d > 0) {
                        $status = 'Alpha';
                    }

                    Absensi::updateOrCreate(
                        ['murid_id' => $m->id, 'jadwal_id' => $jadwalRina1->id, 'tanggal' => $tgl],
                        [
                            'status' => $status,
                            'catatan' => $catatan,
                            'dicatat_oleh' => $guruRina->id,
                        ]
                    );
                }
            }

            if ($jadwalRina2 && $muridList2->isNotEmpty() && $d > 0) {
                foreach ($muridList2 as $idx => $m) {
                    $status = 'Hadir';
                    $catatan = null;

                    if ($idx === 1) {
                        $status = 'Sakit';
                        $catatan = 'Flu dan batuk';
                    }

                    Absensi::updateOrCreate(
                        ['murid_id' => $m->id, 'jadwal_id' => $jadwalRina2->id, 'tanggal' => $tgl],
                        [
                            'status' => $status,
                            'catatan' => $catatan,
                            'dicatat_oleh' => $guruRina->id,
                        ]
                    );
                }
            }
        }
    }
}
