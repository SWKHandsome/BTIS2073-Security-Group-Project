<?php

use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MockInboxController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (Auth::check() && $request->session()->get('2fa_verified') === true) {
        return redirect('/dashboard');
    }

    return redirect()->route('login');
});

Route::get('/activate', [ActivationController::class, 'show'])->name('activate.show');
Route::post('/activate', [ActivationController::class, 'store'])->name('activate.store');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/otp', [TwoFactorController::class, 'show'])->name('otp.show');
Route::post('/otp', [TwoFactorController::class, 'verify'])->name('otp.verify');
Route::post('/otp/resend', [TwoFactorController::class, 'resend'])->name('otp.resend');

Route::get('/mock-inbox', [MockInboxController::class, 'index'])->name('mock-inbox.index');

Route::middleware(['auth', '2fa.verified', 'not.banned', 'idle.timeout'])->group(function (): void {
    Route::get('/dashboard', function () {
        return response('Campus Portal Dashboard', 200);
    })->name('dashboard');
});
