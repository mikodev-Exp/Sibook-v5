<?php

use App\Http\Controllers\SuperUser\DashboardController;
use App\Http\Controllers\SuperUser\PermohonanController;
use App\Http\Controllers\SuperUser\PengaturanController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:super_user'])
    ->prefix('superuser')
    ->name('superuser.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // Fitur Permohonan
        Route::get('/permohonan', [PermohonanController::class, 'index'])->name('permohonan.index');
        Route::get('/permohonan/{permohonan}', [PermohonanController::class, 'show'])->name('permohonan.show');
        Route::get('/permohonan/{permohonan}/dokumen/{dokumen}', [PermohonanController::class, 'dokumen'])->name('permohonan.dokumen');
        Route::post('/permohonan/{permohonan}/approve', [PermohonanController::class, 'approve'])->name('permohonan.approve');
        Route::post('/permohonan/{permohonan}/reject', [PermohonanController::class, 'reject'])->name('permohonan.reject');

        // Rangkuman Nilai & Wawancara Mahasiswa
        Route::patch('/mahasiswa/{user}/rangkuman', [PermohonanController::class, 'updateRangkuman'])->name('mahasiswa.rangkuman.update');

        // Fitur Presensi Mahasiswa Magang (Rekap)
        Route::get('/presensi', [\App\Http\Controllers\SuperUser\PresensiController::class, 'index'])->name('presensi.index');
        Route::get('/presensi/export-rekap', [\App\Http\Controllers\SuperUser\PresensiController::class, 'exportRekap'])->name('presensi.export-rekap');
        Route::get('/presensi/export', [\App\Http\Controllers\SuperUser\PresensiController::class, 'export'])->name('presensi.export');
        
        // Fitur Pengaturan
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });