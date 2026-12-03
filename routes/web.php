<?php

use App\Http\Controllers\AegisController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/login'));

Route::get('/login', [AegisController::class, 'showLogin'])->name('login');
Route::post('/login/verify-credentials', [AegisController::class, 'verifyCredentials'])->middleware('throttle:5,1');
Route::post('/login/complete-2fa', [AegisController::class, 'complete2fa']);
Route::post('/login/log-2fa-failed', [AegisController::class, 'log2faFailed']);

Route::middleware('auth')->group(function () {
    // 1. RUTE KHUSUS MAHASISWA
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/dashboard', [AegisController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil', [AegisController::class, 'profil'])->name('profil');
        Route::get('/update-password', [AegisController::class, 'showUpdatePassword'])->name('password.edit');
        Route::post('/update-password', [AegisController::class, 'updatePassword'])->name('password.update');
        Route::post('/enroll-face', [AegisController::class, 'enrollFace']);
        Route::get('/mata-kuliah', [AegisController::class, 'daftarMataKuliah'])->name('matkul.index');
        Route::get('/nilai-mata-kuliah', [AegisController::class, 'nilaiMataKuliah'])->name('matkul.nilai');
        Route::get('/pembayaran-spp', [AegisController::class, 'pembayaranSpp'])->name('spp.index');
        Route::post('/pembayaran-spp', [AegisController::class, 'tambahTagihanSpp'])->name('spp.store');
    });

    // 2. RUTE KHUSUS DOSEN
    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/dashboard', [AegisController::class, 'dosenDashboard'])->name('dashboard');
        Route::post('/mata-kuliah', [AegisController::class, 'storeMataKuliahDosen'])->name('matkul.store');
        Route::post('/nilai', [AegisController::class, 'storeNilaiDosen'])->name('nilai.store');
    });

    // 3. RUTE KHUSUS ADMIN
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AegisController::class, 'adminDashboard'])->name('dashboard');
        Route::post('/enroll-face', [AegisController::class, 'enrollAdminFace'])->name('enroll-face');
        Route::post('/mahasiswa', [AegisController::class, 'storeMahasiswa'])->name('mahasiswa.store');
        Route::post('/dosen', [AegisController::class, 'storeDosen'])->name('dosen.store');
        Route::put('/mahasiswa/{userId}', [AegisController::class, 'updateMahasiswa'])->name('mahasiswa.update');
        Route::post('/users/{id}/toggle-status', [AegisController::class, 'toggleUserStatus'])->name('users.toggle');
        Route::post('/users/{id}/reset-face', [AegisController::class, 'resetUserFace'])->name('users.reset-face');
        Route::post('/spp/{id}/approve', [AegisController::class, 'approveSpp'])->name('spp.approve');
    });

    Route::post('/logout', [AegisController::class, 'logout'])->name('logout');
});