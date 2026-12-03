<?php

use App\Http\Controllers\SuperUser\DashboardController;
use App\Http\Controllers\SuperUser\PermohonanController;
use App\Http\Controllers\SuperUser\PengaturanController;
use App\Http\Controllers\SuperUser\UjianController;
use App\Http\Controllers\SuperUser\PresensiController;
use App\Http\Controllers\SuperUser\PresensiLemburController;
use App\Http\Controllers\SuperUser\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:super_user'])
    ->prefix('superuser')
    ->name('superuser.')
    ->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // Fitur Permohonan Magang (Finalisasi)
        Route::get('/permohonan', [PermohonanController::class, 'index'])->name('permohonan.index');
        Route::get('/permohonan/{permohonan}', [PermohonanController::class, 'show'])->name('permohonan.show');
        Route::get('/permohonan/{permohonan}/dokumen/{dokumen}', [PermohonanController::class, 'dokumen'])->name('permohonan.dokumen');
        Route::post('/permohonan/{permohonan}/approve', [PermohonanController::class, 'approve'])->name('permohonan.approve');
        Route::post('/permohonan/{permohonan}/reject', [PermohonanController::class, 'reject'])->name('permohonan.reject');

        // Rangkuman Nilai & Wawancara Mahasiswa
        Route::patch('/mahasiswa/{user}/rangkuman', [PermohonanController::class, 'updateRangkuman'])->name('mahasiswa.rangkuman.update');

        // Fitur Presensi Mahasiswa Magang (Rekap)
        Route::get('/presensi/export-rekap', [PresensiController::class, 'exportRekap'])->name('presensi.export-rekap');
        Route::get('/presensi/export', [PresensiController::class, 'export'])->name('presensi.export');
        Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
        Route::get('/presensi/lembur/export', [PresensiLemburController::class, 'export'])->name('presensi.lembur.export');
        Route::get('/presensi/lembur', [PresensiLemburController::class, 'index'])->name('presensi.lembur');
        
        // Fitur Manajemen User & Alokasi Tim Peserta Magang
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');

        // Fitur Manajemen Ujian & Token
        Route::get('/ujian', [UjianController::class, 'index'])->name('ujian.index');
        Route::put('/ujian/links', [UjianController::class, 'updateLinks'])->name('ujian.links.update');
        Route::get('/ujian/{permohonan}', [UjianController::class, 'show'])->name('ujian.show');
        Route::put('/ujian/{permohonan}', [UjianController::class, 'update'])->name('ujian.update');
        Route::post('/ujian/{permohonan}/token', [UjianController::class, 'regenerateToken'])->name('ujian.token');
        
        // Fitur Pengaturan
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });