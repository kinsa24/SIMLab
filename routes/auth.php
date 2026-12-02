<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordOtpController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::get('register', [RegisteredUserController::class, 'create'])
    ->name('register');
Route::get('login', [AuthenticatedSessionController::class, 'create'])
    ->name('login');

Route::middleware('guest')->group(function () {
    Route::post('register', [RegisteredUserController::class, 'store']);

    // Verifikasi email setelah registrasi mandiri.
    Route::get('verifikasi-email', [EmailVerificationController::class, 'show'])
        ->name('verification.email');
    Route::post('verifikasi-email', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:30,1')
        ->name('verification.email.verify');
    Route::post('kirim-ulang-verifikasi-email', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:30,1')
        ->name('verification.email.resend');

    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:30,1');
});

Route::middleware('auth:admin,laboran,mahasiswa,dosen')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

// Lupa password mandiri (hanya akun mahasiswa/dosen).
Route::middleware('guest:admin,mahasiswa,dosen')->group(function () {
    Route::get('lupa-password', [PasswordOtpController::class, 'createRequest'])
        ->name('password.request');
    Route::post('lupa-password', [PasswordOtpController::class, 'send'])
        ->middleware('throttle:20,1')
        ->name('password.email');

    Route::get('verifikasi-otp', [PasswordOtpController::class, 'createVerify'])
        ->name('password.otp');
    Route::post('verifikasi-otp', [PasswordOtpController::class, 'verify'])
        ->middleware('throttle:30,1')
        ->name('password.otp.verify');
    Route::post('kirim-ulang-otp', [PasswordOtpController::class, 'resend'])
        ->middleware('throttle:30,1')
        ->name('password.otp.resend');

    Route::get('password-baru', [PasswordOtpController::class, 'createReset'])
        ->name('password.reset');
    Route::post('password-baru', [PasswordOtpController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});
