<?php

use App\Http\Controllers\Admin\CandidateInvitationController;
use App\Http\Controllers\Admin\SessionInvitationController;
use App\Http\Controllers\Admin\SessionResultController;
use App\Http\Controllers\Admin\TestSessionController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttemptRunnerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ParticipantAccessController;
use App\Http\Controllers\PesertaController;
use Illuminate\Support\Facades\Route;

// Auth
Route::get('/', [AuthController::class, 'index']);
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login-act', [AuthController::class, 'loginAct']);
Route::get('/register', [AuthController::class, 'register']);
Route::post('/register-act', [AuthController::class, 'registerAct']);
Route::post('/logout', [AuthController::class, 'logout']);

// Portal Akses Peserta (Passwordless: By Code & By Invitation)
Route::get('/akses', [ParticipantAccessController::class, 'showCodeForm'])->name('participant.access');
Route::post('/akses/verify', [ParticipantAccessController::class, 'verifyCode'])->name('participant.access.verify');
Route::get('/invite/{token}', [ParticipantAccessController::class, 'showInviteForm'])->name('participant.invite');
Route::post('/invite/{token}/verify', [ParticipantAccessController::class, 'verifyInvite'])->name('participant.invite.verify');

Route::middleware(['participant.attempt'])->prefix('sesi')->group(function () {
    Route::get('/profil', [ParticipantAccessController::class, 'showProfile'])->name('participant.profile');
    Route::post('/profil', [ParticipantAccessController::class, 'saveProfile'])->name('participant.profile.save');
    Route::get('/persetujuan', [ParticipantAccessController::class, 'showConsent'])->name('participant.consent');
    Route::post('/foto-verifikasi', [ParticipantAccessController::class, 'uploadVerificationPhoto'])->name('participant.photo');
    Route::post('/persetujuan', [ParticipantAccessController::class, 'acceptConsent'])->name('participant.consent.accept');
    Route::get('/kerjakan', [ParticipantAccessController::class, 'showRunnerLobby'])->name('participant.runner');
    Route::post('/modul/{moduleState}/mulai', [AttemptRunnerController::class, 'startModule'])->name('participant.module.start');
    Route::get('/modul/{moduleState}', [AttemptRunnerController::class, 'showModule'])->name('participant.module.show');
    Route::post('/modul/{moduleState}/autosave', [AttemptRunnerController::class, 'autosave'])->name('participant.module.autosave');
    Route::post('/modul/{moduleState}/submit', [AttemptRunnerController::class, 'submitModule'])->name('participant.module.submit');
    Route::post('/submit', [AttemptRunnerController::class, 'submitAttempt'])->name('participant.attempt.submit');
    Route::get('/selesai', [ParticipantAccessController::class, 'showCompleted'])->name('participant.completed');
});

// Admin & Laporan
Route::middleware(['role:Admin'])->group(function () {
    Route::get('/admin-dashboard', [AdminController::class, 'index']);
    Route::post('/saveAdminSetting', [AdminController::class, 'saveAdminSetting']);

    // Undang Kandidat (Personal / By Invitation)
    Route::get('/admin/invitations', [CandidateInvitationController::class, 'index'])->name('admin.invitations.index');
    Route::get('/admin/invitations/create', [CandidateInvitationController::class, 'create'])->name('admin.invitations.create');
    Route::post('/admin/invitations', [CandidateInvitationController::class, 'store'])->name('admin.invitations.store');
    Route::post('/admin/invitations/{invitation}/send', [CandidateInvitationController::class, 'send'])->name('admin.invitations.send');
    Route::patch('/admin/invitations/{invitation}/revoke', [CandidateInvitationController::class, 'revoke'])->name('admin.invitations.revoke');
    Route::delete('/admin/invitations/{invitation}', [CandidateInvitationController::class, 'destroy'])->name('admin.invitations.destroy');

    // Sesi Psikotes (Massal / By Code)
    Route::get('/admin/sessions', [TestSessionController::class, 'index'])->name('admin.sessions.index');
    Route::get('/admin/sessions/create', [TestSessionController::class, 'create'])->name('admin.sessions.create');
    Route::post('/admin/sessions', [TestSessionController::class, 'store'])->name('admin.sessions.store');
    Route::get('/admin/sessions/{testSession}', [TestSessionController::class, 'show'])->name('admin.sessions.show');
    Route::get('/admin/sessions/{testSession}/edit', [TestSessionController::class, 'edit'])->name('admin.sessions.edit');
    Route::put('/admin/sessions/{testSession}', [TestSessionController::class, 'update'])->name('admin.sessions.update');
    Route::patch('/admin/sessions/{testSession}/status', [TestSessionController::class, 'updateStatus'])->name('admin.sessions.status');
    Route::post('/admin/sessions/{testSession}/regenerate-code', [TestSessionController::class, 'regenerateCode'])->name('admin.sessions.regenerate-code');
    Route::delete('/admin/sessions/{testSession}', [TestSessionController::class, 'destroy'])->name('admin.sessions.destroy');

    // Undangan Peserta (By Invitation — 1 Peserta Personal)
    Route::post('/admin/sessions/{testSession}/invitations', [SessionInvitationController::class, 'store'])->name('admin.sessions.invitations.store');
    Route::post('/admin/sessions/{testSession}/invitations/{invitation}/send', [SessionInvitationController::class, 'send'])->name('admin.sessions.invitations.send');
    Route::post('/admin/sessions/{testSession}/invitations/{invitation}/regenerate', [SessionInvitationController::class, 'regenerateLink'])->name('admin.sessions.invitations.regenerate');
    Route::patch('/admin/sessions/{testSession}/invitations/{invitation}/revoke', [SessionInvitationController::class, 'revoke'])->name('admin.sessions.invitations.revoke');
    Route::delete('/admin/sessions/{testSession}/invitations/{invitation}', [SessionInvitationController::class, 'destroy'])->name('admin.sessions.invitations.destroy');

    // Hasil & Scoring Sesi (HR)
    Route::get('/admin/sessions/{testSession}/results', [SessionResultController::class, 'index'])->name('admin.sessions.results');
    Route::get('/admin/sessions/{testSession}/results/export', [SessionResultController::class, 'exportCsv'])->name('admin.sessions.results.export');
    Route::get('/admin/attempts/{testAttempt}', [SessionResultController::class, 'showAttempt'])->name('admin.attempts.show');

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
