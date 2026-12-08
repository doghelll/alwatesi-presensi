<?php

use App\Http\Controllers\Auth\GantiPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\GuruPiketController;
use App\Http\Controllers\GuruPresensiController;
use App\Http\Controllers\GuruWaliKelasController;
use App\Http\Controllers\PiketAuditLogController;
use App\Http\Controllers\PiketDataMasterController;
use App\Http\Controllers\PiketExportLaporanController;
use App\Http\Controllers\PiketJadwalController;
use App\Http\Controllers\PiketMapelController;
use App\Http\Controllers\PiketMuridController;
use Illuminate\Support\Facades\Route;

// Rute Publik / Tamu: halaman login dan proses autentikasi pengguna.
Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

// Rute Terautentikasi (semua role): logout dan ganti password wajib/sukarela.
Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
    Route::get('/ganti-password', [GantiPasswordController::class, 'show'])->name('ganti-password');
    Route::post('/ganti-password', [GantiPasswordController::class, 'update'])->name('ganti-password.update');
});

// Rute Khusus Role Guru (prefix /guru, wajib sudah ganti password awal).
Route::middleware(['auth', 'harus.ganti.password', 'is.teacher'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        // Dashboard jadwal mengajar hari ini & riwayat absensi yang pernah diisi guru.
        Route::get('/dashboard', [GuruPresensiController::class, 'dashboard'])->name('dashboard');
        Route::get('/riwayat', [GuruPresensiController::class, 'riwayat'])->name('riwayat');

        // Fitur Wali Kelas: memantau absensi kelas binaan dan mencatat tindak lanjut.
        Route::get('/wali-kelas', [GuruWaliKelasController::class, 'index'])->name('wali-kelas');
        Route::post('/wali-kelas/absensi/{absensi}/tindak-lanjut', [GuruWaliKelasController::class, 'storeTindakLanjut'])->name('wali-kelas.tindak-lanjut.store');

        // Profil dan unggah foto akun Guru.
        Route::get('/profil', [GuruPresensiController::class, 'profil'])->name('profil');
        Route::put('/profil', [GuruPresensiController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/foto', [GuruPresensiController::class, 'updateFotoProfil'])->name('profil.photo.update');

        // Pengisian presensi murid per jadwal pelajaran oleh Guru pengajar.
        Route::get('/jadwal/{jadwal}/presensi', [GuruPresensiController::class, 'create'])->name('presensi.create');
        Route::post('/jadwal/{jadwal}/presensi', [GuruPresensiController::class, 'store'])->name('presensi.store');
    });

// Rute Khusus Role Guru Piket (prefix /piket, wajib sudah ganti password awal).
Route::middleware(['auth', 'harus.ganti.password', 'is.duty.teacher'])
    ->prefix('piket')
    ->name('piket.')
    ->group(function () {
        // Dashboard monitoring kelas & status presensi harian seluruh sekolah.
        Route::get('/dashboard', [GuruPiketController::class, 'dashboard'])->name('dashboard');

        // Profil dan unggah foto akun Guru Piket (memakai controller profil yang sama).
        Route::get('/profil', [GuruPresensiController::class, 'profil'])->name('profil');
        Route::put('/profil', [GuruPresensiController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/foto', [GuruPresensiController::class, 'updateFotoProfil'])->name('profil.photo.update');

        // Pengisian/koreksi presensi oleh Guru Piket & detail absensi per kelas.
        Route::get('/jadwal/{jadwal}/presensi', [GuruPiketController::class, 'presensi'])->name('presensi.create');
        Route::post('/jadwal/{jadwal}/presensi', [GuruPiketController::class, 'simpanPresensi'])->name('presensi.store');
        Route::get('/kelas/{kelas}', [GuruPiketController::class, 'kelasDetail'])->name('kelas.detail');
        Route::post('/absensi/{absensi}/toggle-hubungi', [GuruPiketController::class, 'toggleHubungi'])->name('absensi.toggle-hubungi');

        // Riwayat kehadiran per murid untuk pemantauan Guru Piket.
        Route::get('/riwayat-murid', [GuruPiketController::class, 'riwayatMurid'])->name('riwayat');

        // Data Master (Kelas & Tahun Ajaran) yang dikelola Guru Piket.
        Route::get('/data-master', [PiketDataMasterController::class, 'index'])->name('master');
        Route::post('/data-master/kelas', [PiketDataMasterController::class, 'storeKelas'])->name('master.kelas.store');
        Route::put('/data-master/kelas/{kelas}', [PiketDataMasterController::class, 'updateKelas'])->name('master.kelas.update');
        Route::patch('/data-master/kelas/{kelas}/status', [PiketDataMasterController::class, 'toggleKelasStatus'])->name('master.kelas.status');
        Route::post('/data-master/tahun-ajaran', [PiketDataMasterController::class, 'storeTahunAjaran'])->name('master.tahun-ajaran.store');
        Route::patch('/data-master/tahun-ajaran/{tahunAjaran}/aktifkan', [PiketDataMasterController::class, 'activateTahunAjaran'])->name('master.tahun-ajaran.activate');

        // Data Master: Murid (CRUD, aksi massal, impor CSV, unduh template CSV).
        Route::post('/data-master/murid', [PiketMuridController::class, 'store'])->name('master.murid.store');
        Route::post('/data-master/murid/bulk', [PiketMuridController::class, 'bulk'])->name('master.murid.bulk');
        Route::post('/data-master/murid/impor', [PiketMuridController::class, 'import'])->name('master.murid.import');
        Route::get('/data-master/murid/template', [PiketMuridController::class, 'template'])->name('master.murid.template');
        Route::put('/data-master/murid/{murid}', [PiketMuridController::class, 'update'])->name('master.murid.update');
        Route::patch('/data-master/murid/{murid}/status', [PiketMuridController::class, 'toggleStatus'])->name('master.murid.status');

        // Data Master: Mata Pelajaran (tambah, ubah, aktif/nonaktif).
        Route::post('/data-master/mapel', [PiketMapelController::class, 'store'])->name('master.mapel.store');
        Route::put('/data-master/mapel/{mapel}', [PiketMapelController::class, 'update'])->name('master.mapel.update');
        Route::patch('/data-master/mapel/{mapel}/status', [PiketMapelController::class, 'toggleStatus'])->name('master.mapel.status');

        // Data Master: Jadwal KBM, Export Excel Jadwal, & Penugasan Guru Pengganti.
        Route::get('/data-master/jadwal/export', [PiketJadwalController::class, 'export'])->name('master.jadwal.export');
        Route::post('/data-master/jadwal', [PiketJadwalController::class, 'store'])->name('master.jadwal.store');
        Route::put('/data-master/jadwal/{jadwal}', [PiketJadwalController::class, 'update'])->name('master.jadwal.update');
        Route::delete('/data-master/jadwal/{jadwal}', [PiketJadwalController::class, 'destroy'])->name('master.jadwal.destroy');
        Route::post('/data-master/jadwal/{jadwal}/pengganti', [PiketJadwalController::class, 'storePengganti'])->name('master.jadwal.pengganti.store');
        Route::delete('/data-master/jadwal-pengganti/{pengganti}', [PiketJadwalController::class, 'destroyPengganti'])->name('master.jadwal.pengganti.destroy');

        // Export Laporan Presensi (filter tampilan, unduh PDF, unduh Excel).
        Route::get('/export-laporan', [PiketExportLaporanController::class, 'index'])->name('export');
        Route::get('/export-laporan/pdf', [PiketExportLaporanController::class, 'pdf'])->name('export.pdf');
        Route::get('/export-laporan/excel', [PiketExportLaporanController::class, 'excel'])->name('export.excel');

        // Audit Log: catatan riwayat perubahan data/aktivitas sistem untuk Guru Piket.
        Route::get('/audit-log', [PiketAuditLogController::class, 'index'])->name('audit-log');
    });
