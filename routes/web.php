<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KostController;

Route::get('/', [KostController::class, 'home'])->name('home');
Route::get('/sewa-kost', [KostController::class, 'sewa'])->name('sewa');
Route::post('/booking', [KostController::class, 'storeBooking'])->name('booking.store');

// Pengaduan Publik / Penyewa
Route::get('/pengaduan', [KostController::class, 'pengaduanIndex'])->name('pengaduan.cek');
Route::post('/pengaduan/verify', [KostController::class, 'verifyPenyewa'])->name('pengaduan.verify');
Route::post('/pengaduan/store', [KostController::class, 'storePengaduan'])->name('pengaduan.store');
Route::get('/pengaduan/reset', function () {
    session()->forget(['penyewa_id', 'penyewa_nama']);
    return redirect()->route('pengaduan.cek');
})->name('pengaduan.reset');

// Login sederhana (bisa dikembangkan dengan Auth Laravel Breeze)
Route::get('/login', function () {
    return redirect()->route('admin.dashboard');
})->name('login');

// Dashboard Admin & Sub-halaman
Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [KostController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::get('/pengguna', [KostController::class, 'adminDashboard'])->name('admin.pengguna');
    Route::get('/pengaduan', [KostController::class, 'adminDashboard'])->name('admin.pengaduan');
    Route::get('/transaksi', [KostController::class, 'adminDashboard'])->name('admin.transaksi');

    // Verifikasi Booking (ACC / Tolak)
    Route::get('/booking', [KostController::class, 'adminBooking'])->name('admin.booking');
    Route::post('/booking/{id}/approve', [KostController::class, 'approveBooking'])->name('admin.booking.approve');
    Route::post('/booking/{id}/reject', [KostController::class, 'rejectBooking'])->name('admin.booking.reject');
});

// Autentikasi Google
Route::get('/login', [KostController::class, 'showLogin'])->name('login');
Route::post('/login/google', [KostController::class, 'processGoogleLogin'])->name('login.google.process');
Route::get('/logout', [KostController::class, 'logout'])->name('logout');

// Dashboard masing-masing role
Route::get('/petugas/dashboard', [KostController::class, 'petugasDashboard'])->name('petugas.dashboard');
Route::get('/penyewa/dashboard', [KostController::class, 'penyewaDashboard'])->name('penyewa.dashboard');

Route::get('/pengaduan/reset', function () {
    session()->forget([
        'penyewa_verified_id',
        'penyewa_verified_nama',
        'penyewa_verified_kode',
        'penyewa_verified_kamar',
    ]);
    return redirect()->route('pengaduan.cek');
})->name('pengaduan.reset');

// Pembayran
Route::get('/penyewa/dashboard', [KostController::class, 'penyewaDashboard'])->name('penyewa.dashboard');
Route::get('/penyewa/tagihan', [KostController::class, 'penyewaTagihan'])->name('penyewa.tagihan');
Route::post('/penyewa/tagihan/{id}/bayar', [KostController::class, 'bayarTagihanMidtrans'])->name('penyewa.tagihan.bayar');

// Halaman Petugas
Route::get('/petugas/dashboard', [KostController::class, 'petugasDashboard'])->name('petugas.dashboard');
Route::get('/petugas/verifikasi/{id?}', [KostController::class, 'petugasVerifikasi'])->name('petugas.verifikasi');
Route::post('/petugas/verifikasi/{id}', [KostController::class, 'petugasUpdateVerifikasi'])->name('petugas.verifikasi.update');
Route::get('/petugas/riwayat', [KostController::class, 'petugasRiwayat'])->name('petugas.riwayat');
Route::post('/petugas/riwayat/{id}/status', [KostController::class, 'petugasUpdateStatusCepat'])->name('petugas.riwayat.status');