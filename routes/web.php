<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\OfficerController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\TermsController;
use Illuminate\Support\Facades\Route;

// Beranda, Peta Publik, & Dokumen Legalitas
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/peta-sebaran', [MapController::class, 'index'])->name('map.index');
Route::get('/laporan/{ticket}', [ReportController::class, 'show'])->name('reports.show');
Route::get('/syarat-ketentuan', [TermsController::class, 'showPublicTerms'])->name('terms.show');
Route::get('/kebijakan-privasi', [TermsController::class, 'showPrivacyPolicy'])->name('privacy.show');

// Autentikasi Tamu - 3 Pintu Terpisah (Separation of Access)
Route::middleware('guest')->group(function () {
    // Pintu 1: Warga / Publik
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Pintu 2: Petugas Lapangan Operasional
    Route::get('/petugas/login', [AuthController::class, 'showOfficerLogin'])->name('officer.login');
    Route::post('/petugas/login', [AuthController::class, 'officerLogin']);

    // Rute Verifikasi OTP Email (Khusus Warga & Petugas)
    Route::get('/verifikasi-otp', [AuthController::class, 'showOtpChallenge'])->name('auth.otp.challenge');
    Route::post('/verifikasi-otp', [AuthController::class, 'verifyOtp'])->name('auth.otp.verify');
    Route::post('/verifikasi-otp/kirim-ulang', [AuthController::class, 'resendOtp'])->name('auth.otp.resend');

    // Pintu 3: Administrator Sistem (Privileged Access)
    Route::get('/admin-auth/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin-auth/login', [AuthController::class, 'adminLogin']);

    // Rute Two-Factor Authentication (2FA) Khusus Administrator
    Route::get('/admin-auth/verify-2fa', [AuthController::class, 'showTwoFactorChallenge'])->name('admin.2fa.challenge');
    Route::post('/admin-auth/verify-2fa', [AuthController::class, 'verifyTwoFactor'])->name('admin.2fa.verify');
    Route::post('/admin-auth/verify-2fa/recovery', [AuthController::class, 'verifyTwoFactorRecovery'])->name('admin.2fa.recovery');

    Route::get('/admin-auth/setup-2fa', [AuthController::class, 'showTwoFactorSetup'])->name('admin.2fa.setup');
    Route::post('/admin-auth/setup-2fa', [AuthController::class, 'confirmTwoFactorSetup'])->name('admin.2fa.confirm');
});

// Logout, Session Management & Persetujuan Syarat & Ketentuan
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/session/status', [AuthController::class, 'sessionStatus'])->name('session.status');
Route::post('/session/ping', [AuthController::class, 'sessionPing'])->name('session.ping')->middleware('auth');
Route::post('/session/idle-logout', [AuthController::class, 'sessionIdleLogout'])->name('session.idleLogout');

Route::middleware('auth')->group(function () {
    Route::get('/persetujuan-ketentuan', [TermsController::class, 'showConsent'])->name('terms.consent');
    Route::post('/persetujuan-ketentuan', [TermsController::class, 'acceptConsent'])->name('terms.accept');
});

// Menu Warga & Pelaporan (Harus Login & Setuju T&C)
Route::middleware(['auth', 'terms'])->group(function () {
    Route::get('/buat-laporan', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/buat-laporan', [ReportController::class, 'store'])->name('reports.store');
    Route::post('/laporan/{ticket}/dukung', [ReportController::class, 'toggleSupport'])->name('reports.support');
    Route::get('/laporan-saya', [ReportController::class, 'myReports'])->name('reports.my');

    // Saluran Tanya-Jawab / Klarifikasi Terlindungi (Masked Two-Way Clarification)
    Route::post('/laporan/{ticket}/pesan', [ReportController::class, 'sendMessage'])->name('reports.sendMessage');
});

// Menu Otoritas Super Admin: Buka Identitas Pelapor untuk Audit
Route::post('/laporan/{ticket}/buka-identitas', [ReportController::class, 'unmaskReporter'])
    ->name('reports.unmask')
    ->middleware(['auth', 'role:admin', 'terms']);

// Menu Khusus Role 2: Petugas Lapangan & Admin
Route::middleware(['auth', 'role:officer,admin', 'terms'])->group(function () {
    Route::get('/ruang-petugas', [OfficerController::class, 'index'])->name('officer.index');
    Route::post('/ruang-petugas/{report}/terima', [OfficerController::class, 'quickAccept'])->name('officer.quickAccept');
    Route::post('/ruang-petugas/{report}/update', [OfficerController::class, 'updateStatus'])->name('officer.updateStatus');
    Route::post('/laporan/{ticket}/update-status', [ReportController::class, 'updateStatus'])->name('reports.updateStatus');
});

// Menu Khusus Role 3: Administrator Sistem
Route::middleware(['auth', 'role:admin', 'terms'])->prefix('panel-admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::post('/tambah-petugas', [AdminController::class, 'addOfficer'])->name('addOfficer');
    Route::post('/ubah-role/{user}', [AdminController::class, 'changeRole'])->name('changeRole');
    Route::post('/hapus-user/{user}', [AdminController::class, 'deleteUser'])->name('deleteUser');
    Route::post('/tambah-kategori', [AdminController::class, 'addCategory'])->name('addCategory');
    Route::post('/hapus-kategori/{category}', [AdminController::class, 'deleteCategory'])->name('deleteCategory');
});
