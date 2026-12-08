# Roadmap & Task Checklist — Alwatesi Presensi (Presensi Digital)

Dokumen ini melacak rencana dan progres pengerjaan transformasi antarmuka (UI) dan fitur sistem Presensi Digital agar sesuai dengan PRD dan referensi desain visual di `public/images/reference_ui/`.

---

## 🎨 Standar Desain Sistem (Berdasarkan `reference_ui` & PRD)
- **Warna Brand Header & Aksen**: Deep Purple (`#3B0A5E` / `#44146a` / `#4a186d`)
- **Background Utama**: `#F8F9FD`
- **Kartu (Card)**: Putih `#FFFFFF`, `border-radius: 12px` / `16px`, soft border `#E2E8F0`
- **Font**: *Plus Jakarta Sans*
- **Palet Status Kehadiran**:
  - Hadir: `#22C55E` (Hijau)
  - Sakit: `#3B82F6` (Biru)
  - Izin: `#F59E0B` (Amber / Oranye)
  - Dispen: `#14B8A6` (Teal)
  - Alpha: `#EF4444` (Merah)

---

## 📋 Progres & Daftar Tugas (TODO List)

### Fase 1: Fondasi & Autentikasi
- [x] Struktur database & relasi (Guru, Murid, Kelas, Mapel, Jadwal, Jadwal Pengganti, Absensi, AbsensiLog)
- [x] Autentikasi & Authorization Middleware (`harus.ganti.password`, `is.teacher`, `is.duty.teacher`)
- [x] Seeder data awal & Artisan command `buat:piket`
- [x] **UI Halaman Login (`LOG-In.jpg`)**:
  - [x] Layout split 2 kolom: banner doodle ungu di kiri ("Presensi Digital mencatat..."), kartu putih "Selamat Datang" di kanan
  - [x] Input username/NUPTK & password dengan ikon dan styling rounded
  - [x] Tombol "Masuk" warna ungu pekat dan subteks petunjuk peran
  - [x] Notifikasi error yang rapi dan selaras

---

### Fase 2: Layout & Tema Global UI
- [x] **Layout Utama & Header Banner (`reference_ui`)**:
  - [x] Header banner deep purple (`#44146a`) dengan border halus
  - [x] Logo topi toga (`logo-circle.png` / icon) + teks institusi "SMA Negeri 8 Mandiri / Alwatesi Presensi" + subjudul "PRESENSI DIGITAL"
  - [x] Tab navigasi horizontal berbentuk pill putih semi-transparan dengan state aktif/hover
  - [x] Navigasi dinamis sesuai role:
    - Guru: `Dashboard`, `Riwayat Saya`, `Profil`
    - Guru Piket: `Dashboard Piket`, `Riwayat Murid`, `Data Master`, `Export Laporan`
  - [x] Profil pengguna di pojok kanan atas (avatar bulat, nama lengkap, role badge, dan dropdown menu logout/ganti password)
  - [x] Wrapper container desktop-first yang responsif dan padding konsisten

---

### Fase 3: Sisi Guru (UI & Fungsionalitas)
- [x] **Dashboard Jadwal Mengajar Guru (`PILIH KELAS V2.jpg`)**:
  - [x] Heading salam personal: "Selamat pagi/siang, [Nama Guru]" + tanggal hari ini
  - [x] Kartu Jam Digital berjalan (`HH:MM:SS`) & tanggal aktif
  - [x] Card ringkasan: Total Jadwal Mengajar, Sudah Diabsen, Perlu Tindakan
  - [x] Alert banner jadwal berikutnya ("Jadwal berikutnya dimulai dalam X menit di kelas...")
  - [x] Tabel jadwal mengajar hari ini dengan kolom Jam, Kelas, Mata Pelajaran, dan tombol aksi "Isi Presensi"
- [x] **Input Presensi Kelas (`ABSENSI KELAS.jpg`)**:
  - [x] Header navigasi: tombol "← Kembali", label kelas, jam ke, mapel, badge tanggal dan waktu
  - [x] Tabel daftar siswa terurut nomor absen
  - [x] 5 tombol pill interaktif per siswa (*Hadir, Sakit, Izin, Dispen, Alpha*) dengan warna aktif spesifik
  - [x] Sticky bottom bar dengan counter real-time (Hadir, Sakit, Izin, Dispen, Alpha)
  - [x] Tombol "Simpan Absensi" dengan icon disk
- [x] **Riwayat Absensi Saya (`RIWAYAT.jpg`)**:
  - [x] Kartu metrik: Sesi bulan ini, Total kehadiran, Sakit & Izin, Alpha
  - [x] Filter pencarian kelas/mapel, rentang waktu bulan, dan filter kelas
  - [x] Tabel riwayat sesi absensi yang pernah diisi + status ringkasan
  - [x] Aksi Lihat / Edit (sesuai aturan hari yang sama)
- [x] **Profil Guru (`PROFIL.jpg`)**:
  - [x] Kartu ringkasan foto profil, nama, NUPTK, mapel diampu, status akun aktif
  - [x] Form informasi pribadi (nama tampilan, NUPTK)
  - [x] Form ganti password terintegrasi (password saat ini, password baru min 8 huruf+angka, konfirmasi)

---

### Fase 4: Sisi Guru Piket (UI & Fungsionalitas)
- [x] **Dashboard Guru Piket (`DASHBOARD PIKET.jpg`)**:
  - [x] 5 Kartu metrik atas: Total Hadir, Total Sakit, Total Izin, Total Alpha, dan kartu penanda *Belum Diabsen* yang ditonjolkan
  - [x] Filter tanggal berjalan dan form live search kelas/guru
  - [x] Tabel pemantauan seluruh kelas: Kelas, Jam Ke, Guru Pengajar, Jumlah Siswa, Status Badge (*Sudah Diabsen* hijau / *Belum Diabsen* merah)
  - [x] Tombol aksi cepat: Export PDF & Export Excel
- [x] **Detail Kelas & Tindak Lanjut Siswa (`KELAS.jpg`)**:
  - [x] Breadcrumb navigasi dan badge status presensi kelas
  - [x] Kartu siswa tidak hadir dikelompokkan per tab/kolom status (*Sakit, Izin, Alpha*)
  - [x] Informasi wali murid, nomor kontak, dan tombol integrasi WhatsApp "Hubungi Orang Tua"
  - [x] Toggle / badge indikator "Sudah Dihubungi"
- [x] **Riwayat Kehadiran per Murid (`RIWAYAT PIKET.jpg`)**:
  - [x] Form pencarian murid by nama/NIS, filter kelas, dan filter semester berdasarkan rentang data Tahun Ajaran
  - [x] Kartu profil siswa terpilih: persentase kehadiran `(Hadir + Dispen) / total`, counter semua status
  - [x] Tabel log kehadiran murid per tanggal, kelas, mapel, jam, status, dan catatan
  - [x] Tombol "Cetak Riwayat"
- [x] **Manajemen Data Master (`DATA MASTER/`)**:
  - [x] 4 Tab navigasi Data Master: Kelas, Murid, Mata Pelajaran, Jadwal
  - [x] Tab Kelas (`KELAS.jpg`): Tabel kelas, wali kelas, jumlah murid aktif, status, aksi Tambah/Edit/Nonaktifkan/Aktifkan kembali
  - [x] Tab Murid (`MURID.jpg`): Tabel murid, NIS, nama wali, jenis kelamin, status, modal Tambah/Edit/Impor Data (impor via CSV; aksi "Hapus" di mockup diganti **Nonaktifkan** sesuai PRD 5.6)
  - [x] Tab Mata Pelajaran (`MATA PELAJARAN.jpg`): Tabel mata pelajaran & kode mapel (tanpa kolom Guru Pengampu sesuai PRD 6.4)
  - [x] Tab Jadwal (`PER KELAS.jpg` & `PER GURU.jpg`): Grid mingguan jadwal (Senin-Jumat, Sabtu muncul bila ada jadwal; Jam 1-8), penanda *Bentrok*, mode per kelas & per guru, modal Ubah Jadwal, Guru Pengganti per tanggal
- [x] **Export Laporan (`EXPORT LAPORAN.jpg`)**:
  - [x] Filter laporan: Periode (pilih Tahun Ajaran/semester atau Kustom), Kelas, Murid, Status
  - [x] Kartu ringkasan metrik pratinjau (Total Siswa, Total Pertemuan, Rata-rata Kehadiran, Sakit, Dispen, Izin, Alpha)
  - [x] Tabel pratinjau rekap murid dengan kolom *Dispen* tersendiri & persentase akurat
  - [x] Tombol unduh laporan dalam format PDF dan Excel

---

## 📝 Catatan Fase 4
- Unduhan PDF & Excel dibuat tanpa paket baru (`app/Support/SimplePdf.php`, `XlsxWriter.php`); PRD menyebut dompdf + laravel-excel, bisa diganti nanti hanya di `PiketExportLaporanController`.
- Impor murid memakai CSV (format Excel belum ditentukan di PRD §12).
- Warna status Dispen di `status-badge` diperbaiki dari ungu ke teal.

---

## 🚀 Pembaruan Fitur (Rekomendasi Tambahan)

### Prioritas Tinggi
- [x] **Input & Koreksi Absensi oleh Guru Piket**
  - [x] Guru Piket dapat mengisi absensi untuk kelas yang belum diabsen (via `/piket/jadwal/{jadwal}/presensi`)
  - [x] Guru Piket dapat mengoreksi status absensi yang sudah tersimpan
  - [x] Catat siapa yang melakukan perubahan (`diubah_oleh`) dan riwayat perubahan di `absensi_log`
  - [x] Tampilkan indikator visual (badge "Terkoreksi" / "Input Piket") jika data diinput/dikoreksi oleh Guru Piket

- [x] **Pengelolaan Jadwal Pengganti**
   - [x] Halaman CRUD untuk jadwal pengganti
   - [x] Pilih jadwal asli → tanggal → guru pengganti → catatan
   - [x] Tampilkan badge dan informasi guru pengganti di Dashboard Guru
   - [x] Tampilkan informasi guru asli dan alasan penggantian di halaman Input Absensi
   - Verifikasi: validasi jadwal pengganti sudah tersedia; integrasi tampilan guru diperbarui pada `GuruPresensiController` dan view guru

- [x] **Dashboard Guru Piket yang Lebih Aktif**
  - [x] Ringkasan real-time hari ini: total kelas sudah/belum diabsen
  - [x] Jumlah siswa berdasarkan status (Hadir, Sakit, Izin, Dispen, Alpha)
  - [x] Tombol cepat aksi langsung “Isi Presensi” & “Koreksi” di tabel pemantauan kelas
  - [x] Tombol akses cepat “Buka Lembar Presensi” di halaman Detail Kelas

---

## 🛠️ Catatan Perbaikan Data Master
- **Perbaikan Tambah Jadwal Baru (Data Master — Jadwal)**:
  - Memperbaiki inisialisasi instance Modal Bootstrap/Tabler di `resources/views/layouts/app.blade.php` dan `_jadwal.blade.php` sehingga modal tidak error saat dipicu.
  - Mengubah tombol aksi di header Data Master tab Jadwal dari teks "Ubah Jadwal" menjadi **"Tambah Jadwal"** dengan ikon plus.
  - Menambahkan placeholder pilihan ("Pilih hari", "Pilih jam pelajaran") pada modal create agar tidak otomatis terkunci ke "Senin Jam 1" yang seringkali sudah terisi.
  - Menambahkan indikator error dan pesan validasi spesifik berbahasa Indonesia langsung di dalam modal jadwal.
  - Memperbaiki redirect target setelah penyimpanan agar langsung mengarahkan tampilan ke kelas jadwal yang baru ditambahkan/diperbarui.
   - *(Catatan sesuai instruksi pengguna: Bagian jadwal "Per Guru" dibiarkan tetap seperti semula tanpa diubah.)*
   - *(Verifikasi lanjutan: `window.bootstrap` diinisialisasi aman di layout dan partial jadwal sebelum pemanggilan instance Modal Tabler.)*

### Prioritas Sedang
- [x] **Halaman Wali Kelas**
  - [x] Tampilkan menu dan halaman khusus hanya untuk guru yang ditetapkan sebagai wali kelas
  - [x] Tampilkan catatan ketidakhadiran murid dari seluruh guru yang mengajar kelas binaan
  - [x] Informasi yang ditampilkan: nama murid, tanggal, mata pelajaran, status, catatan, dan guru pencatat
  - [x] Sediakan filter berdasarkan kelas, bulan, murid, dan status kehadiran
  - [x] Batasi data hanya pada kelas yang memiliki guru tersebut sebagai wali kelas
  - [x] Jadikan halaman bersifat read-only agar wali kelas tidak mengubah absensi guru lain
  - [x] Gunakan indikator `sudah_dihubungi` untuk menandai catatan yang sudah ditindaklanjuti
  - [x] Wali kelas dapat menyimpan catatan teguran dan menandai catatan sebagai sudah ditindaklanjuti
  - [x] Simpan riwayat tindak lanjut berdasarkan absensi dan wali kelas
  - [x] Migrasi `wali_kelas_tindak_lanjuts` dijalankan pada database MySQL aktif
  - Implementasi: `guru.wali-kelas`, `GuruWaliKelasController`, `WaliKelasTindakLanjut`, dan `resources/views/guru/wali-kelas.blade.php`
  - Verifikasi: test fitur wali kelas, Pint, route check, dan migrasi berhasil; full test masih memiliki kegagalan lama pada `DatabaseSeederTest` karena akun `guru1` tidak ditemukan

- [x] **Filter & Rekap Lanjutan**
  - [x] Filter rekap berdasarkan: periode, kelas, mapel, guru, status kehadiran
  - [x] Ranking siswa dengan Alpha terbanyak
  - [x] Rekap per kelas dan per guru dalam satu tampilan

- [ ] **Notifikasi Kelas Belum Diabsen**
  - Notifikasi di dashboard jika ada kelas yang belum diabsen melewati jam tertentu
  - Indikator warna (merah/kuning) untuk kelas yang terlambat diabsen

- [ ] **Keterangan dari Wali Kelas**
  - Form input keterangan ketidakhadiran oleh wali kelas / Guru Piket
  - Keterangan muncul di detail kelas pada dashboard Guru Piket

### Prioritas Rendah
- [x] **Audit Log Sederhana**
  - [x] Catat perubahan penting: absensi, data master, jadwal
  - [x] Tampilkan riwayat perubahan (siapa, kapan, apa yang diubah)

- [x] **Bulk Action Data Master**
  - [x] Nonaktifkan banyak siswa sekaligus
  - [x] Pindah kelas massal
  - [x] Update status massal

## 📝 Laporan Perubahan (3 Desember 2026)

### Profil dan Foto Profil
- [x] Menghapus menu Profil dari tab navigasi dan memindahkannya ke menu avatar untuk Guru dan Guru Piket
- [x] Menambahkan unggah foto profil dengan format JPG, PNG, atau WEBP, maksimal 2 MB
- [x] Menampilkan foto profil pada halaman profil dan avatar navbar
- [x] Mengganti foto lama setelah foto baru berhasil disimpan
- [x] Menambahkan kolom nullable `foto_profil` pada tabel `guru`
- [x] Memperbaiki overflow horizontal pada halaman profil di layar mobile
- Migrasi `2026_12_03_124527_add_foto_profil_to_guru_table` diterapkan pada database MySQL lokal dan link `public/storage` dibuat.
- Verifikasi: Pint lulus; `php artisan test --compact tests/Feature/GuruProfilTest.php` lulus dengan 4 tes dan 29 assertion. Alur menu profil diperiksa melalui browser dan tampilan mobile tidak mengalami overflow.
- Catatan build: `npm run build` belum berhasil karena Vite belum terpasang dan repository tidak memiliki lockfile. Dependency tidak diubah.