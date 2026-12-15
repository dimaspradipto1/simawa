<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeasiswaBaznasController;
use App\Http\Controllers\BeasiswaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\InstitusiController;
use App\Http\Controllers\KejuaraanController;
use App\Http\Controllers\PrestasiBelmawaController;
use App\Http\Controllers\PrestasiMandiriController;
use App\Http\Controllers\RekapitulasiController;
use App\Http\Controllers\RekognisiController;
use App\Http\Controllers\SertifikasiController;
use App\Http\Controllers\LogoProdiController;
use App\Http\Controllers\TemplateLpjController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\KtaSettingController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\DropboxController;
use App\Http\Controllers\GoogleDriveAuthController;
use App\Http\Controllers\SkpMahasiswaController;
use Illuminate\Support\Facades\Route;

// Google Drive OAuth Callback
Route::get('/google-drive/callback', [GoogleDriveAuthController::class, 'callback'])->name('google-drive.callback');

// Dropbox OAuth Callback
Route::get('/dropbox/callback', [DropboxController::class, 'callback'])->name('dropbox.callback');

Route::controller(AuthController::class)->group(function () {
    Route::get('/', 'login')->name('login')->middleware('guest');
    Route::get('/login', 'login')->middleware('guest');
    Route::post('/login', 'authenticate')->name('login.post')->middleware('guest');
    Route::get('/register', 'register')->name('register')->middleware('guest');
    Route::post('/register', 'storeRegister')->name('register.post')->middleware('guest');
    Route::post('/logout', 'logout')->name('logout')->middleware('auth');
});

Route::middleware(['auth', 'checkrole'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    // Rekapitulasi & Pelaporan Routes
    Route::get('/rekapitulasi', [RekapitulasiController::class, 'index'])->name('rekapitulasi.index');
    Route::get('/rekapitulasi/pdf', [RekapitulasiController::class, 'exportPdf'])->name('rekapitulasi.pdf');
    Route::get('/rekapitulasi/excel', [RekapitulasiController::class, 'exportExcel'])->name('rekapitulasi.excel');

    // Profile Routes
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile.show');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Change Password Routes
    Route::get('/change-password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/change-password', [AuthController::class, 'updatePassword'])->name('password.update');

    // User Management Resource Routes
    Route::delete('users/bulk-delete', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::resource('users', UserController::class);

    // Dosen Resource & Import Routes
    Route::get('dosen/template/download', [DosenController::class, 'downloadTemplate'])->name('dosen.template');
    Route::post('dosen/import', [DosenController::class, 'import'])->name('dosen.import');
    Route::delete('dosen/bulk-delete', [DosenController::class, 'bulkDestroy'])->name('dosen.bulk-destroy');
    Route::resource('dosen', DosenController::class);

    // Beasiswa BAZNAS Dedicated Resource Routes
    Route::delete('beasiswa-baznas/bulk-delete', [BeasiswaBaznasController::class, 'bulkDestroy'])->name('beasiswa-baznas.bulk-destroy');
    Route::get('beasiswa-baznas/{beasiswa_baznas}/download/{field}/{index}', [BeasiswaBaznasController::class, 'downloadFile'])->name('beasiswa-baznas.download');
    Route::resource('beasiswa-baznas', BeasiswaBaznasController::class)->parameters(['beasiswa-baznas' => 'beasiswaBaznas']);

    // Beasiswa Routes (Kepri, UKT/SPP Bantuan Kementrian)
    Route::prefix('beasiswa/{jenis}')
        ->whereIn('jenis', ['baznas', 'kepri', 'ukt-kementrian'])
        ->name('beasiswa.')
        ->group(function () {
            Route::get('/', [BeasiswaController::class, 'index'])->name('index');
            Route::get('/create', [BeasiswaController::class, 'create'])->name('create');
            Route::post('/', [BeasiswaController::class, 'store'])->name('store');
            Route::delete('/bulk-delete', [BeasiswaController::class, 'bulkDestroy'])->name('bulk-destroy');
            Route::get('/{beasiswa}/download', [BeasiswaController::class, 'downloadFile'])->name('download');
            Route::get('/{beasiswa}', [BeasiswaController::class, 'show'])->name('show');
            Route::get('/{beasiswa}/edit', [BeasiswaController::class, 'edit'])->name('edit');
            Route::put('/{beasiswa}', [BeasiswaController::class, 'update'])->name('update');
            Route::delete('/{beasiswa}', [BeasiswaController::class, 'destroy'])->name('destroy');
        });

    // Prestasi Belmawa Resource Routes
    Route::delete('prestasi-belmawa/bulk-delete', [PrestasiBelmawaController::class, 'bulkDestroy'])->name('prestasi-belmawa.bulk-destroy');
    Route::resource('prestasi-belmawa', PrestasiBelmawaController::class);

    // Prestasi Mandiri Resource Routes
    Route::get('prestasi-mandiri/template-lpj/download', [PrestasiMandiriController::class, 'downloadTemplateLpj'])->name('prestasi-mandiri.template-lpj');
    Route::delete('prestasi-mandiri/bulk-delete', [PrestasiMandiriController::class, 'bulkDestroy'])->name('prestasi-mandiri.bulk-destroy');
    Route::get('prestasi-mandiri/{prestasi_mandiri}/download-lpj', [PrestasiMandiriController::class, 'downloadUploadedLpj'])->name('prestasi-mandiri.download-lpj');
    Route::get('prestasi-mandiri/{prestasi_mandiri}/download-file/{type}', [PrestasiMandiriController::class, 'downloadFile'])->name('prestasi-mandiri.download-file');
    Route::resource('prestasi-mandiri', PrestasiMandiriController::class);

    // Satuan Kredit Poin (SKP) Mahasiswa Routes
    Route::get('skp/calculate-preview', [SkpMahasiswaController::class, 'calculatePreview'])->name('skp.calculate-preview');
    Route::get('skp/transkrip/{user?}', [SkpMahasiswaController::class, 'transkrip'])->name('skp.transkrip');
    Route::get('skp/transkrip/{user}/cetak', [SkpMahasiswaController::class, 'cetakPdf'])->name('skp.cetak-pdf');
    Route::post('skp/{skp}/verify', [SkpMahasiswaController::class, 'verify'])->name('skp.verify');
    Route::resource('skp', SkpMahasiswaController::class);

    // Rekognisi Resource Routes
    Route::delete('rekognisi/bulk-delete', [RekognisiController::class, 'bulkDestroy'])->name('rekognisi.bulk-destroy');
    Route::resource('rekognisi', RekognisiController::class);

    // Sertifikasi Resource Routes
    Route::delete('sertifikasi/bulk-delete', [SertifikasiController::class, 'bulkDestroy'])->name('sertifikasi.bulk-destroy');
    Route::resource('sertifikasi', SertifikasiController::class);

    // Kejuaraan / Ajang / Lomba Resource Routes
    Route::delete('kejuaraan/bulk-delete', [KejuaraanController::class, 'bulkDestroy'])->name('kejuaraan.bulk-destroy');
    Route::resource('kejuaraan', KejuaraanController::class);

    // Institusi Resource Routes
    Route::delete('institusi/bulk-delete', [InstitusiController::class, 'bulkDestroy'])->name('institusi.bulk-destroy');
    Route::resource('institusi', InstitusiController::class);

    // Logo Ormawa & Prodi Resource Routes
    Route::delete('logo-ormawa/bulk-delete', [LogoProdiController::class, 'bulkDestroy'])->name('logo-prodi.bulk-destroy');
    Route::resource('logo-ormawa', LogoProdiController::class)->parameters(['logo-ormawa' => 'logoProdi'])->names('logo-prodi');
    Route::get('logo-prodi', fn() => redirect()->route('logo-prodi.index'));

    // Pengaturan KTA Resource Routes (Superadmin & Admin BKAK)
    Route::get('kta-setting', [KtaSettingController::class, 'index'])->name('kta-setting.index');
    Route::put('kta-setting', [KtaSettingController::class, 'update'])->name('kta-setting.update');

    // Backup Database & Storage Routes (Superadmin & Admin BKAK)
    Route::get('backup-database-storage', [DatabaseBackupController::class, 'index'])->name('database-backup.index');
    Route::get('backup-database-storage/export-sql', [DatabaseBackupController::class, 'export'])->name('database-backup.export');
    Route::post('backup-database-storage/import-sql', [DatabaseBackupController::class, 'import'])->name('database-backup.import');
    Route::get('backup-database-storage/export-storage', [DatabaseBackupController::class, 'exportPublicStorage'])->name('database-backup.storage-public');
    Route::post('backup-database-storage/import-storage', [DatabaseBackupController::class, 'importPublicStorage'])->name('database-backup.storage-public.import');

    // Template LPJ Resource Routes
    Route::get('template-lpj/{template_lpj}/download', [TemplateLpjController::class, 'download'])->name('template-lpj.download');
    Route::delete('template-lpj/bulk-delete', [TemplateLpjController::class, 'bulkDestroy'])->name('template-lpj.bulk-destroy');
    Route::resource('template-lpj', TemplateLpjController::class);

    // Google Drive Integration Routes
    Route::get('/google-drive/auth', [GoogleDriveAuthController::class, 'connect'])->name('google-drive.auth');
    Route::post('/google-drive/sync-local', [GoogleDriveAuthController::class, 'syncLocal'])->name('google-drive.sync-local');
    Route::get('/google-drive/status', [GoogleDriveAuthController::class, 'status'])->name('google-drive.status');

    // Dropbox Integration Routes
    Route::get('/dropbox/connect', [DropboxController::class, 'connect'])->name('dropbox.connect');
    Route::get('/dropbox/status', [DropboxController::class, 'status'])->name('dropbox.status');
    Route::post('/dropbox/sync-local', [DropboxController::class, 'syncLocal'])->name('dropbox.sync-local');
    Route::post('/dropbox/test-upload', [DropboxController::class, 'testUpload'])->name('dropbox.test-upload');
    Route::post('/dropbox/disconnect', [DropboxController::class, 'disconnect'])->name('dropbox.disconnect');
});