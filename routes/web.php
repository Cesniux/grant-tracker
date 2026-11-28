<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CallController;
use App\Http\Controllers\ExpectedCallController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/calls');
    Route::resource('calls', CallController::class)->except('show');
    Route::resource('expected-calls', ExpectedCallController::class)->except(['index', 'show']);
});
