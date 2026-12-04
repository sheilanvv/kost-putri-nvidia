<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update/Buat Tabel Users (Admin, Petugas, Penyewa, Calon Penyewa)
        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('kode_penyewa')->nullable()->unique(); // Contoh: PNY001 untuk input ID Penyewa
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('no_hp');
            $table->enum('role', ['Admin', 'Petugas', 'Penyewa', 'Calon Penyewa'])->default('Calon Penyewa');
            $table->string('nomor_kamar')->nullable(); // Contoh: Kamar 1, Kamar 7
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // 2. Tabel Kamar (Untuk halaman Sewa Kost)
        Schema::create('kamars', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kamar');
            $table->enum('kategori', ['Kamar atas', 'Kamar bawah']);
            $table->decimal('harga', 12, 2)->default(1300000);
            $table->enum('status', ['Tersedia', 'Terisi'])->default('Tersedia');
            $table->json('fasilitas')->nullable();
            $table->timestamps();
        });

        // 3. Tabel Bookings (Verifikasi Booking oleh Admin)
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('no_hp');
            $table->string('email');
            $table->string('kategori_kamar'); // Kamar atas / Kamar bawah
            $table->enum('status', ['Menunggu', 'Berhasil', 'Gagal'])->default('Menunggu');
            $table->timestamps();
        });

        // 4. Tabel Pengaduan (Form Pengaduan, Manajemen Admin, Verifikasi Petugas, Riwayat Penyewa)
        Schema::create('pengaduans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('kategori'); // Listrik, Air, AC, Perabotan, Lainnya
            $table->string('lokasi');   // Kamar 1, Area lantai 2, Area Dapur
            $table->text('deskripsi');
            $table->string('foto_kerusakan')->nullable();
            $table->enum('prioritas', ['Rendah', 'Sedang', 'Tinggi'])->default('Sedang');
            $table->enum('status', ['Belum diperbaiki', 'Dalam Perbaikan', 'Selesai'])->default('Belum diperbaiki');
            $table->text('tanggapan_petugas')->nullable();
            $table->string('bukti_perbaikan')->nullable();
            $table->timestamps();
        });

        // 5. Tabel Tagihan & Transaksi (Dashboard Penyewa, Tagihan Pembayaran, Data Transaksi Admin)
        Schema::create('tagihans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('nomor_kamar');
            $table->string('bulan_tagihan'); // Contoh: November 2026
            $table->date('jatuh_tempo');
            $table->decimal('jumlah', 12, 2)->default(1300000);
            $table->string('metode_pembayaran')->nullable(); // Transfer Bank
            $table->enum('status_pembayaran', ['Belum Lunas', 'Menunggu', 'Lunas', 'Gagal'])->default('Belum Lunas');
            $table->timestamps();
        });

        // 6. Tabel Pengumuman (Peraturan Kost, Jadwal Perbaikan AC)
        Schema::create('pengumumans', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->text('isi');
            $table->string('ikon')->default('megaphone'); // megaphone / calendar
            $table->timestamps();
        });

        // 7. Tabel Pesan (Chat antara Penyewa dan Petugas)
        Schema::create('pesans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengirim_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('penerima_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->text('isi_pesan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesans');
        Schema::dropIfExists('pengumumans');
        Schema::dropIfExists('tagihans');
        Schema::dropIfExists('pengaduans');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('kamars');
        Schema::dropIfExists('users');
    }
};
