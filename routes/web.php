<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PaymentController;

// Public search and verification routes with rate limiting (REV-19)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/', function () {
        return view('home');
    });
    Route::get('/verify-translator', function () {
        return view('verify-translator-search');
    });
    Route::get('/search', [DocumentController::class, 'search']);
    Route::get('/verify/{documentId}', [DocumentController::class, 'showPublicVerify']);
    Route::get('/search-translators', [AuthController::class, 'searchTranslators']);
    Route::get('/verify-translator/{translatorId}', [AuthController::class, 'showPublicTranslator']);
    Route::get('/api/check-member/{memberNo}', [AuthController::class, 'checkMember']);
    Route::get('/uploads/{filename}', [AuthController::class, 'serveUpload'])->where('filename', '[A-Za-z0-9._-]+');
});

// Install Super Admin Route
Route::get('/install', [AuthController::class, 'showInstallForm']);
Route::post('/install', [AuthController::class, 'installSuperAdmin']);

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'doLogin'])->middleware('throttle:15,1');
    Route::get('/login/2fa', [AuthController::class, 'showTwoFactorForm']);
    Route::post('/login/2fa', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:15,1');
    Route::post('/login/2fa/resend', [AuthController::class, 'resendTwoFactorOtp'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'register']);
    Route::post('/register', [AuthController::class, 'doRegister'])->middleware('throttle:10,1');
    Route::get('/daftar-anggota', [AuthController::class, 'register']);
    Route::post('/daftar-anggota', [AuthController::class, 'doRegister'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'forgotPasswordView']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:10,1');
    Route::get('/reset-password', [AuthController::class, 'resetPasswordView']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
});

// Protected Portal Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboards & Profile Configuration
    Route::get('/admin', [AdminController::class, 'dashboard']);
    Route::get('/admin/profile', [AdminController::class, 'profile']);
    Route::post('/admin/profile', [AuthController::class, 'updateProfile']);
    Route::post('/admin/profile/sk-change-request', [AuthController::class, 'submitSkChangeRequest']);
    Route::post('/admin/profile/sk-change-request/{id}/cancel', [AuthController::class, 'cancelSkChangeRequest']);
    Route::post('/admin/profile/2fa', [AuthController::class, 'updateTwoFactorSettings']);
    Route::post('/admin/profile/2fa/recovery-codes', [AuthController::class, 'regenerateTwoFactorRecoveryCodes']);

    // Admin Approval for Translator SK & Language Direction Change Requests
    Route::post('/admin/sk-change-requests/{id}/approve', [AdminController::class, 'approveSkChangeRequest']);
    Route::post('/admin/sk-change-requests/{id}/reject', [AdminController::class, 'rejectSkChangeRequest']);

    // Document Management
    Route::get('/admin/documents/new', [AdminController::class, 'createDocument']);
    Route::get('/admin/documents/export-excel', [DocumentController::class, 'exportExcel']);
    Route::post('/admin/documents', [DocumentController::class, 'store']);
    Route::get('/admin/documents/{id}/edit', [AdminController::class, 'editDocument']);
    Route::post('/admin/documents/{id}/update', [DocumentController::class, 'update']);
    Route::post('/admin/documents/{id}/archive', [DocumentController::class, 'archive']);
    Route::post('/admin/documents/{id}/toggle-qr', [DocumentController::class, 'toggleQr']);
    Route::post('/admin/documents/import-json', [DocumentController::class, 'importJson']);

    // User management for Super Admin / Admin
    Route::get('/admin/users', [AdminController::class, 'users']);
    Route::post('/admin/users', [AdminController::class, 'storeUser']);
    Route::post('/admin/users/{id}/update', [AdminController::class, 'updateUser']);
    Route::post('/admin/users/{id}/verify', [AdminController::class, 'verifyUser']);
    Route::post('/admin/users/{id}/reject', [AdminController::class, 'rejectUser']);
    Route::post('/admin/users/{id}/renew', [AdminController::class, 'renewUserMembership']);
    Route::post('/admin/users/{id}/send-reminder', [AdminController::class, 'sendExpiryReminder']);
    Route::post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);
    Route::post('/admin/users/{id}/topup', [AdminController::class, 'topupUserPoints']);
    Route::post('/admin/users/import-json', [AdminController::class, 'importTranslatorsJson']);

    // Audit logs for Super Admin
    Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs']);

    // Master Data CRUD
    Route::get('/admin/document-types', [AdminController::class, 'documentTypes']);
    Route::post('/admin/document-types', [AdminController::class, 'storeDocumentType']);
    Route::post('/admin/document-types/{id}/update', [AdminController::class, 'updateDocumentType']);
    Route::post('/admin/document-types/{id}/delete', [AdminController::class, 'deleteDocumentType']);

    Route::get('/admin/language-directions', [AdminController::class, 'languageDirections']);
    Route::post('/admin/language-directions', [AdminController::class, 'storeLanguageDirection']);
    Route::post('/admin/language-directions/{id}/update', [AdminController::class, 'updateLanguageDirection']);
    Route::post('/admin/language-directions/{id}/delete', [AdminController::class, 'deleteLanguageDirection']);

    // Dynamic System Settings (WordPress-style)
    Route::get('/admin/settings', [AdminController::class, 'settings']);
    Route::post('/admin/settings', [AdminController::class, 'updateSettings']);
    Route::post('/admin/settings/kirimdev', [AdminController::class, 'updateKirimdevSettings']);
    Route::post('/admin/settings/kirimdev/test', [AdminController::class, 'testKirimdevWhatsapp']);

    // Pro Mode Upgrade Checkout & Transaction History
    Route::get('/admin/upgrade', [AdminController::class, 'upgrade']);
    Route::get('/admin/transactions', [AdminController::class, 'transactions']);
    Route::post('/payment/pro-upgrade/create', [PaymentController::class, 'createProUpgradePayment']);
    Route::post('/payment/membership/create', [PaymentController::class, 'createMembershipPayment']);

    // Admin & Super Admin Finance & Payout Management
    Route::get('/admin/finance', [\App\Http\Controllers\FinanceController::class, 'index']);
    Route::post('/admin/finance/sync', [\App\Http\Controllers\FinanceController::class, 'syncLiveXenithData']);
    Route::post('/admin/finance/settings', [\App\Http\Controllers\FinanceController::class, 'updateSettings']);
    Route::post('/admin/finance/payout', [\App\Http\Controllers\FinanceController::class, 'triggerDisbursement']);

    // Discount Vouchers Management (Promo, Unlimited / Expired)
    Route::get('/admin/vouchers', [\App\Http\Controllers\VoucherController::class, 'index']);
    Route::post('/admin/vouchers', [\App\Http\Controllers\VoucherController::class, 'store']);
    Route::post('/admin/vouchers/{id}/update', [\App\Http\Controllers\VoucherController::class, 'update']);
    Route::post('/admin/vouchers/{id}/toggle', [\App\Http\Controllers\VoucherController::class, 'toggleActive']);
    Route::post('/admin/vouchers/{id}/delete', [\App\Http\Controllers\VoucherController::class, 'destroy']);
    Route::post('/api/vouchers/check', [\App\Http\Controllers\VoucherController::class, 'checkVoucher']);

    // Payment Gateway Checkout & Settings (Xenith Pay & Legacy iPaymu)
    Route::post('/admin/settings/ipaymu', [AdminController::class, 'updateIpaymuSettings']);
    Route::post('/payment/ipaymu/create', [PaymentController::class, 'createPayment']);
    Route::post('/payment/xenith/create', [PaymentController::class, 'createPayment']);
    Route::post('/payment/checkout', [PaymentController::class, 'createPayment']);
});

// Xenith Pay Webhook Callback & Return Page
Route::post('/xenith/callback', [PaymentController::class, 'handleXenithCallback']);
Route::get('/xenith/return', [PaymentController::class, 'handleXenithReturn']);
Route::post('/xenith/payout-callback', [\App\Http\Controllers\FinanceController::class, 'handlePayoutCallback']);
Route::post('/api/xenith/payout-callback', [\App\Http\Controllers\FinanceController::class, 'handlePayoutCallback']);

// Legacy iPaymu Webhook Callback & Return Page (Backwards Compatibility)
Route::post('/ipaymu/callback', [PaymentController::class, 'handleCallback']);
Route::get('/ipaymu/return', [PaymentController::class, 'handleReturn']);


