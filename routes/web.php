<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApplicationFileController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CallController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpectedCallController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('calls', CallController::class);
    Route::resource('expected-calls', ExpectedCallController::class)->except(['index', 'show']);

    Route::put('/calls/{call}/application', [ApplicationController::class, 'update'])->name('calls.application.update');
    Route::post('/calls/{call}/application/files', [ApplicationFileController::class, 'store'])->name('calls.application.files.store');
    Route::get('/application-files/{applicationFile}', [ApplicationFileController::class, 'show'])->name('application-files.show');
    Route::delete('/application-files/{applicationFile}', [ApplicationFileController::class, 'destroy'])->name('application-files.destroy');
});
