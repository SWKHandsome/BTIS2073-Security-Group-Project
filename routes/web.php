<?php

use App\Http\Controllers\Auth\ActivationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/activate', [ActivationController::class, 'show'])->name('activate.show');
Route::post('/activate', [ActivationController::class, 'store'])->name('activate.store');
