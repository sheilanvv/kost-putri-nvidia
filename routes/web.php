<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KostController;

// Halaman Publik
Route::get('/', [KostController::class, 'home'])->name('home');
Route::get('/sewa-kost', [KostController::class, 'sewa'])->name('sewa');
Route::post('/booking', [KostController::class, 'storeBooking'])->name('booking.store');

// Pengaduan Penyewa
Route::get('/pengaduan', [KostController::class, 'pengaduanIndex'])->name('pengaduan.cek');
Route::post('/pengaduan/store', [KostController::class, 'storePengaduan'])->name('pengaduan.store');

// Autentikasi Terpadu & Google OAuth
Route::get('/login', [KostController::class, 'showLogin'])->name('login');
Route::post('/login', [KostController::class, 'processLogin'])->name('login.post');
Route::get('/auth/google', [KostController::class, 'redirectToGoogle'])->name('login.google');
Route::get('/auth/google/callback', [KostController::class, 'handleGoogleCallback'])->name('login.google.callback');
Route::get('/logout', [KostController::class, 'logout'])->name('logout');

// Portal Khusus Admin (/admin)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [KostController::class, 'showAdminLogin'])->name('login');
    Route::post('/login', [KostController::class, 'processAdminLogin'])->name('login.post');
    Route::get('/logout', [KostController::class, 'adminLogout'])->name('logout');

    Route::get('/', [KostController::class, 'adminDashboard'])->name('dashboard');
    Route::get('/pengguna', [KostController::class, 'adminPengguna'])->name('pengguna');
    Route::post('/pengguna', [KostController::class, 'storePenggunaAdmin'])->name('pengguna.store');
    Route::put('/pengguna/{id}', [KostController::class, 'updatePenggunaAdmin'])->name('pengaduan.update');
    Route::get('/pengaduan', [KostController::class, 'adminPengaduan'])->name('pengaduan');
    Route::get('/transaksi', [KostController::class, 'adminTransaksi'])->name('transaksi');

    Route::get('/booking', [KostController::class, 'adminBooking'])->name('booking');
    Route::post('/booking/{id}/approve', [KostController::class, 'approveBooking'])->name('booking.approve');
    Route::post('/booking/{id}/reject', [KostController::class, 'rejectBooking'])->name('booking.reject');

    // Kelola Fasilitas, Kategori Kerusakan & Ketersediaan Kamar Kost (Admin)
    Route::get('/kelola-kost', [KostController::class, 'adminKelolaKost'])->name('kelola_kost');

    Route::post('/fasilitas', [KostController::class, 'storeFasilitasKost'])->name('fasilitas.store');
    Route::put('/fasilitas/{id}', [KostController::class, 'updateFasilitasKost'])->name('fasilitas.update');
    Route::delete('/fasilitas/{id}', [KostController::class, 'destroyFasilitasKost'])->name('fasilitas.destroy');

    Route::post('/kategori-kerusakan', [KostController::class, 'storeKategoriKerusakan'])->name('kategori_kerusakan.store');
    Route::put('/kategori-kerusakan/{id}', [KostController::class, 'updateKategoriKerusakan'])->name('kategori_kerusakan.update');
    Route::delete('/kategori-kerusakan/{id}', [KostController::class, 'destroyKategoriKerusakan'])->name('kategori_kerusakan.destroy');

    Route::put('/kamar/{nomorKamar}', [KostController::class, 'updateKamarKost'])->name('kamar.update');

    // Kelola Pengumuman & Pesan Khusus (Admin)
    Route::get('/pengumuman', [KostController::class, 'adminPengumuman'])->name('pengumuman');
    Route::post('/pengumuman', [KostController::class, 'storePengumuman'])->name('pengumuman.store');
    Route::delete('/pengumuman/{id}', [KostController::class, 'destroyPengumuman'])->name('pengumuman.destroy');
});

// Portal Khusus Petugas (/petugas)
Route::prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/login', [KostController::class, 'showPetugasLogin'])->name('login');
    Route::post('/login', [KostController::class, 'processPetugasLogin'])->name('login.post');
    Route::get('/logout', [KostController::class, 'petugasLogout'])->name('logout');

    Route::get('/', [KostController::class, 'petugasDashboard'])->name('dashboard');
    Route::get('/verifikasi/{id?}', [KostController::class, 'petugasVerifikasi'])->name('verifikasi');
    Route::post('/verifikasi/{id}', [KostController::class, 'petugasUpdateVerifikasi'])->name('verifikasi.update');
    Route::get('/riwayat', [KostController::class, 'petugasRiwayat'])->name('riwayat');
    Route::post('/riwayat/{id}/status', [KostController::class, 'petugasUpdateStatusCepat'])->name('riwayat.status');

    Route::get('/pesan-pengumuman', [KostController::class, 'petugasPesanPengumuman'])->name('pesan_pengumuman');
    Route::post('/pesan-pengumuman', [KostController::class, 'petugasStorePengumuman'])->name('pesan_pengumuman.store');
    Route::post('/pesan/balas', [KostController::class, 'petugasBalasPesan'])->name('pesan.balas');
});

// Portal Khusus Penyewa (/penyewa)
Route::prefix('penyewa')->name('penyewa.')->group(function () {
    Route::get('/dashboard', [KostController::class, 'penyewaDashboard'])->name('dashboard');
    Route::get('/tagihan', [KostController::class, 'penyewaTagihan'])->name('tagihan');
    Route::post('/tagihan/{id}/bayar', [KostController::class, 'bayarTagihanMidtrans'])->name('tagihan.bayar');

    Route::get('/pesan-pengumuman', [KostController::class, 'penyewaPesanPengumuman'])->name('pesan_pengumuman');
    Route::post('/pesan-pengumuman', [KostController::class, 'penyewaStorePesan'])->name('pesan.store');
});

Route::post('/penyewa/tagihan/{id}/midtrans-token', [KostController::class, 'createMidtransToken'])->name('penyewa.midtrans.token');
Route::post('/penyewa/tagihan/{id}/midtrans-success', [KostController::class, 'confirmMidtransPayment'])->name('penyewa.midtrans.success');

Route::post('/admin/booking/{id}/acc', [KostController::class, 'accBooking'])->name('admin.booking.acc');
Route::post('/penyewa/tagihan/{id}/midtrans-token', [KostController::class, 'createMidtransToken'])->name('penyewa.midtrans.token');
Route::post('/penyewa/tagihan/{id}/midtrans-success', [KostController::class, 'confirmMidtransPayment'])->name('penyewa.midtrans.success');

Route::delete('/admin/pengguna/{id}', [KostController::class, 'destroyPengguna'])->name('admin.pengguna.destroy');

// Route Penyewa: Tagihan, Tagihan Bulan Depan, & Pengaduan
Route::get('/penyewa/tagihan', [KostController::class, 'tagihanPenyewa'])->name('penyewa.tagihan');
Route::post('/penyewa/tagihan/bulan-depan', [KostController::class, 'buatTagihanBulanDepan'])->name('penyewa.tagihan.bulan_depan');

Route::get('/pengaduan', [KostController::class, 'pengaduanCek'])->name('pengaduan.cek');
Route::post('/pengaduan', [KostController::class, 'storePengaduan'])->name('pengaduan.store');

Route::post('/penyewa/tagihan/bulan-depan', [KostController::class, 'buatTagihanBulanDepan'])->name('penyewa.tagihan.bulan_depan');