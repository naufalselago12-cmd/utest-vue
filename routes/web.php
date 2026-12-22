<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PesertaController;
use Illuminate\Support\Facades\Route;

// Auth
Route::get('/', [AuthController::class, 'index']);
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login-act', [AuthController::class, 'loginAct']);
Route::get('/register', [AuthController::class, 'register']);
Route::post('/register-act', [AuthController::class, 'registerAct']);
Route::get('/logout', [AuthController::class, 'logout']);

// Admin & Laporan
Route::middleware(['role:Admin'])->group(function () {
    Route::get('/admin-dashboard', [AdminController::class, 'index']);
    Route::post('/saveAdminSetting', [AdminController::class, 'saveAdminSetting']);

    Route::get('/kelola-soal-12', [AdminController::class, 'kelolaSoal12']);
    Route::get('/kelola-soal-2', [AdminController::class, 'kelolaSoal2']);
    Route::post('/soal_activation', [AdminController::class, 'soalActivation']);
    Route::get('/detail-soal', [AdminController::class, 'detailSoal']);
    Route::get('/tambah-soal', [AdminController::class, 'tambahSoal']);
    Route::get('/edit-soal', [AdminController::class, 'editSoal']);
    Route::post('/hapus-soal', [AdminController::class, 'hapusSoal']);
    Route::post('/act-tambah-soal', [AdminController::class, 'actTambahSoal']);
    Route::post('/act-edit-soal', [AdminController::class, 'actEditSoal']);

    Route::get('/daftar-peserta', [AdminController::class, 'daftarPeserta']);
    Route::post('/act_activation', [AdminController::class, 'actActivation']);
    Route::post('/bulk-activation', [AdminController::class, 'bulkActivation']);
    Route::post('/hapus-peserta', [AdminController::class, 'hapusPeserta']);
    Route::post('/getPesertaById', [AdminController::class, 'getPesertaById']);

    Route::get('/hasil-tes', [AdminController::class, 'hasilTes']);
    Route::post('/hapus-hasil', [AdminController::class, 'hapusHasil']);
    Route::get('/pengaturan-tes', [AdminController::class, 'pengaturanTes']);
    Route::post('/save-tes', [AdminController::class, 'saveTes']);
    Route::get('/lihat-hasil-12', [AdminController::class, 'lihatHasil12']);

    // Laporan
    Route::get('/laporan-hasil-tes', [LaporanController::class, 'hasilTes']);
    Route::get('/laporan-tes-1', [LaporanController::class, 'tes1']);
    Route::get('/laporan-tes-2', [LaporanController::class, 'tes2']);
});

// Peserta
Route::middleware(['role:Peserta'])->group(function () {
    Route::get('/dashboard', [PesertaController::class, 'index']);
    Route::get('/profile-p', [PesertaController::class, 'profile']);
    Route::post('/set-profile', [PesertaController::class, 'setProfile']);
    Route::get('/foto-diri', [PesertaController::class, 'fotoDiri']);
    Route::post('/simpan-foto', [PesertaController::class, 'simpanFoto']);
    Route::post('/simpanFotoDb', [PesertaController::class, 'simpanFotoDb']);

    Route::get('/tes', [PesertaController::class, 'tes']);
    Route::match(['get', 'post'], '/disc', [PesertaController::class, 'disc']);
    Route::get('/papi', [PesertaController::class, 'papi']);
    Route::get('/tes12', [PesertaController::class, 'tes12']);
    Route::match(['get', 'post'], '/tes2', [PesertaController::class, 'tes2']);
    Route::match(['get', 'post'], '/jawaban', [PesertaController::class, 'jawaban']);
    Route::get('/hasil-disc', [PesertaController::class, 'hasilDisc']);
    Route::post('/saveDisc', [PesertaController::class, 'saveDisc']);
    Route::get('/hasil-papi', [PesertaController::class, 'hasilPapi']);
    Route::post('/savePapi', [PesertaController::class, 'savePapi']);
});
