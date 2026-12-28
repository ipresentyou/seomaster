<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

// ── Guest Routes ──────────────────────────────────────────────────────────────

Route::middleware('guest')->group(function () {

    // Register
    Route::get('/register',  [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,60');

    // Login
    Route::get('/login',  [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    // Forgot Password
    Route::get('/forgot-password',  [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    // Reset Password
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password',        [NewPasswordController::class, 'store'])->name('password.store');

});

// ── Email Verification Link ────────────────────────────────────────────────────
// Bewusst ohne 'auth': der Link wird oft auf dem Handy / in einem anderen Browser
// geöffnet, wo der User nicht eingeloggt ist. Die Signatur schützt den Link.

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// ── Authenticated Routes ───────────────────────────────────────────────────────

Route::middleware('auth')->group(function () {

    // Email Verification
    Route::get('/email/verify',          [EmailVerificationController::class, 'notice'])->name('verification.notice');
    // Wird von der Hinweisseite abgefragt, um nach Bestätigung (auch in anderem Browser) weiterzuleiten.
    Route::get('/email/verify/status',   [EmailVerificationController::class, 'status'])
        ->middleware('throttle:30,1')
        ->name('verification.status');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Confirm Password
    Route::get('/confirm-password',  [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);

    // Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

});
