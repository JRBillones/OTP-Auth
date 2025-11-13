<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\OtpAuthController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/register', [OtpAuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [OtpAuthController::class, 'register']);


Route::get('/login', [OtpAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [OtpAuthController::class, 'login']);


Route::middleware(['guest'])->group(function () {
Route::get('/otp-verify', [OtpAuthController::class, 'showOtpVerificationPage'])->name('otp.verify.page');
Route::post('/otp-verify', [OtpAuthController::class, 'verifyOtp'])->name('otp.verify');


Route::post('/otp-resend', [OtpAuthController::class, 'resendOtp'])
        ->middleware('throttle:3,10')
        ->name('otp.resend');

Route::get('/send-otp', [OtpAuthController::class, 'sendOtpSms']);

});

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('dashboard');
});

require __DIR__.'/auth.php';
