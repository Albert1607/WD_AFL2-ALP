<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TestimoniController;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

// Homepage
Route::get('/', [HomeController::class, 'index'])->name('home');

// Services
Route::get('/layanan', [LayananController::class, 'index'])->name('layanan.index');
Route::get('/layanan/{slug}', [LayananController::class, 'show'])->name('layanan.show');
Route::get('/storage/layanan/{filename}', [LayananController::class, 'image'])
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('layanan.image');

// Testimonials
Route::get('/testimoni', [TestimoniController::class, 'index'])->name('testimoni.index');

// Contact page
Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');

// Authentication (direct login route, no public login button)
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Admin-only service management
Route::get('/admin/layanan/create', [LayananController::class, 'create'])
    ->middleware(['auth', AdminOnly::class])
    ->name('admin.layanan.create');
Route::post('/admin/layanan', [LayananController::class, 'store'])
    ->middleware(['auth', AdminOnly::class])
    ->name('admin.layanan.store');
Route::get('/admin/layanan/{layanan}/edit', [LayananController::class, 'edit'])
    ->middleware(['auth', AdminOnly::class])
    ->name('admin.layanan.edit');
Route::post('/admin/layanan/{layanan}', [LayananController::class, 'update'])
    ->middleware(['auth', AdminOnly::class])
    ->name('admin.layanan.update');
Route::delete('/admin/layanan/{layanan}', [LayananController::class, 'destroy'])
    ->middleware(['auth', AdminOnly::class])
    ->name('admin.layanan.destroy');
