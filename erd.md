# Entity Relationship Diagram (SQL)

Kode SQL berikut merepresentasikan skema tabel utama aplikasi **Alwatesi Presensi** (dapat langsung diimpor ke **dbdiagram.io**, **DrawSQL**, **MySQL Workbench**, atau **DBeaver** untuk menghasilkan ERD).

```sql
CREATE TABLE guru (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    foto_profil VARCHAR(255) NULL,
    username VARCHAR(255) NOT NULL UNIQUE,
    nuptk VARCHAR(255) NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    peran ENUM('guru', 'guru_piket') NOT NULL DEFAULT 'guru',
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    harus_ganti_password TINYINT(1) NOT NULL DEFAULT 0,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE tahun_ajaran (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE kelas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(255) NOT NULL,
    tingkat VARCHAR(10) NOT NULL,
    wali_kelas_id BIGINT UNSIGNED NULL,
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT fk_kelas_wali_kelas FOREIGN KEY (wali_kelas_id) REFERENCES guru(id) ON DELETE RESTRICT
);

CREATE TABLE mata_pelajaran (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_mapel VARCHAR(255) NOT NULL UNIQUE,
    nama_mapel VARCHAR(255) NOT NULL,
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE TABLE murid (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(255) NOT NULL UNIQUE,
    nama VARCHAR(255) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    nomor_absen SMALLINT UNSIGNED NOT NULL,
    nama_wali VARCHAR(255) NULL,
    no_hp_wali VARCHAR(255) NULL,
    kelas_id BIGINT UNSIGNED NOT NULL,
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_murid_kelas_absen (kelas_id, nomor_absen),
    CONSTRAINT fk_murid_kelas FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE RESTRICT
);

CREATE TABLE jam_pelajaran (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jam_ke TINYINT UNSIGNED NOT NULL UNIQUE,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL
);

CREATE TABLE jadwal (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    guru_id BIGINT UNSIGNED NOT NULL,
    mata_pelajaran_id BIGINT UNSIGNED NOT NULL,
    tahun_ajaran_id BIGINT UNSIGNED NOT NULL,
    hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
    jam_ke TINYINT UNSIGNED NOT NULL,
    ruang VARCHAR(255) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_jadwal_slot (tahun_ajaran_id, kelas_id, hari, jam_ke),
    CONSTRAINT fk_jadwal_kelas FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE RESTRICT,
    CONSTRAINT fk_jadwal_guru FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE RESTRICT,
    CONSTRAINT fk_jadwal_mapel FOREIGN KEY (mata_pelajaran_id) REFERENCES mata_pelajaran(id) ON DELETE RESTRICT,
    CONSTRAINT fk_jadwal_tahun_ajaran FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE RESTRICT
);

CREATE TABLE jadwal_pengganti (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jadwal_id BIGINT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    guru_pengganti_id BIGINT UNSIGNED NOT NULL,
    alasan TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_jadwal_pengganti_tanggal (jadwal_id, tanggal),
    CONSTRAINT fk_jadwal_pengganti_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE RESTRICT,
    CONSTRAINT fk_jadwal_pengganti_guru FOREIGN KEY (guru_pengganti_id) REFERENCES guru(id) ON DELETE RESTRICT
);

CREATE TABLE absensi (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    murid_id BIGINT UNSIGNED NOT NULL,
    jadwal_id BIGINT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('Hadir', 'Sakit', 'Izin', 'Dispen', 'Alpha') NOT NULL,
    catatan TEXT NULL,
    sudah_dihubungi TINYINT(1) NOT NULL DEFAULT 0,
    dicatat_oleh BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_absensi_murid_jadwal_tanggal (murid_id, jadwal_id, tanggal),
    CONSTRAINT fk_absensi_murid FOREIGN KEY (murid_id) REFERENCES murid(id) ON DELETE RESTRICT,
    CONSTRAINT fk_absensi_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE RESTRICT,
    CONSTRAINT fk_absensi_dicatat_oleh FOREIGN KEY (dicatat_oleh) REFERENCES guru(id) ON DELETE RESTRICT
);

CREATE TABLE absensi_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    absensi_id BIGINT UNSIGNED NOT NULL,
    status_lama VARCHAR(255) NOT NULL,
    status_baru VARCHAR(255) NOT NULL,
    catatan_lama TEXT NULL,
    catatan_baru TEXT NULL,
    diubah_oleh BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_absensi_log_absensi FOREIGN KEY (absensi_id) REFERENCES absensi(id) ON DELETE RESTRICT,
    CONSTRAINT fk_absensi_log_diubah_oleh FOREIGN KEY (diubah_oleh) REFERENCES guru(id) ON DELETE RESTRICT
);

CREATE TABLE wali_kelas_tindak_lanjuts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    absensi_id BIGINT UNSIGNED NOT NULL,
    wali_kelas_id BIGINT UNSIGNED NOT NULL,
    catatan TEXT NULL,
    ditindaklanjuti_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_tindak_lanjut_absensi_wali (absensi_id, wali_kelas_id),
    CONSTRAINT fk_tindak_lanjut_absensi FOREIGN KEY (absensi_id) REFERENCES absensi(id) ON DELETE RESTRICT,
    CONSTRAINT fk_tindak_lanjut_wali_kelas FOREIGN KEY (wali_kelas_id) REFERENCES guru(id) ON DELETE RESTRICT
);

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guru_id BIGINT UNSIGNED NULL,
    kategori VARCHAR(32) NOT NULL,
    aksi VARCHAR(32) NOT NULL,
    target_type VARCHAR(100) NULL,
    target_id BIGINT UNSIGNED NULL,
    keterangan TEXT NOT NULL,
    nilai_lama JSON NULL,
    nilai_baru JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_logs_kategori (kategori),
    INDEX idx_audit_logs_created_at (created_at),
    CONSTRAINT fk_audit_logs_guru FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE SET NULL
);
```
