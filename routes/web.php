<?php

use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/alur', 'public.alur')->name('alur');

// --- INI YANG BARU DITAMBAHKAN ---
Route::get('/login-pendaftar', function () {
    return view('auth.login-pendaftar');
})->name('pendaftar.login');
// ---------------------------------

Route::get('/dashboard', DashboardRedirectController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/pendaftar.php';
require __DIR__.'/mahasiswa.php';
require __DIR__.'/admin.php';
require __DIR__.'/superuser.php';