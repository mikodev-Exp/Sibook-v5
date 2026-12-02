<?php

use App\Http\Controllers\Pendaftar\DashboardController;
use App\Http\Controllers\Pendaftar\RegisterController;
use App\Http\Controllers\Pendaftar\UjianController;
use Illuminate\Support\Facades\Route;

// ==========================================
// RUTE PUBLIK (Bisa diakses tanpa login)
// ==========================================
Route::get('/register-magang', [RegisterController::class, 'showForm'])->name('pendaftar.register');
Route::post('/register-magang', [RegisterController::class, 'store'])->name('pendaftar.register.store');

// ==========================================
// RUTE PENDAFTAR (Wajib Login)
// ==========================================
Route::middleware(['auth', 'verified', 'role:pendaftar,mahasiswa'])
    ->prefix('pendaftar')
    ->name('pendaftar.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // Fitur Ujian (Pendaftar)
        Route::get('/ujian', [UjianController::class, 'index'])->name('ujian.index');
        Route::post('/ujian/verify', [UjianController::class, 'verifyToken'])->name('ujian.verify');
    });