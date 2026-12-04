<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class KostSeeder extends Seeder
{
    public function run(): void
    {
        // Users sesuai Figma
        $karinaId = DB::table('users')->insertGetId([
            'kode_penyewa' => 'PNY001',
            'name' => 'Karina',
            'username' => 'Karina123',
            'email' => 'karina@gmail.com',
            'no_hp' => '081234567890',
            'role' => 'Penyewa',
            'nomor_kamar' => 'Kamar 1',
            'password' => Hash::make('password'),
            'created_at' => now(),
        ]);

        $annisaId = DB::table('users')->insertGetId([
            'kode_penyewa' => 'PNY002',
            'name' => 'Annisa',
            'username' => 'Annisalucu',
            'email' => 'annisa@gmail.com',
            'no_hp' => '081234567890',
            'role' => 'Penyewa',
            'nomor_kamar' => 'Kamar 7',
            'password' => Hash::make('password'),
            'created_at' => now(),
        ]);

        $petugasId = DB::table('users')->insertGetId([
            'kode_penyewa' => null,
            'name' => 'Harto',
            'username' => 'Hartoajah',
            'email' => 'harto@gmail.com',
            'no_hp' => '081234567890',
            'role' => 'Petugas',
            'nomor_kamar' => null,
            'password' => Hash::make('password'),
            'created_at' => now(),
        ]);

        DB::table('users')->insert([
            'kode_penyewa' => null,
            'name' => 'Andra',
            'username' => 'Andranaufal',
            'email' => 'andra@gmail.com',
            'no_hp' => '081234567890',
            'role' => 'Admin',
            'nomor_kamar' => null,
            'password' => Hash::make('password'),
            'created_at' => now(),
        ]);

        // Pengaduan sesuai Figma
        DB::table('pengaduans')->insert([
            [
                'user_id' => $karinaId,
                'kategori' => 'AC',
                'lokasi' => 'Kamar 1',
                'deskripsi' => 'AC bocor',
                'prioritas' => 'Sedang',
                'status' => 'Selesai',
                'created_at' => '2026-08-10 08:00:00',
            ],
            [
                'user_id' => $annisaId,
                'kategori' => 'Air',
                'lokasi' => 'Kamar 7',
                'deskripsi' => 'WC mampet',
                'prioritas' => 'Sedang',
                'status' => 'Belum diperbaiki',
                'created_at' => '2026-08-20 09:00:00',
            ],
            [
                'user_id' => $karinaId,
                'kategori' => 'Perabotan',
                'lokasi' => 'Kamar 1',
                'deskripsi' => 'Pintu kamar mandi tidak bisa di tutup',
                'prioritas' => 'Sedang',
                'status' => 'Dalam Perbaikan',
                'created_at' => '2026-10-12 10:00:00',
            ],
        ]);

        // Pengumuman sesuai Figma
        DB::table('pengumumans')->insert([
            [
                'judul' => 'Peraturan Kost',
                'isi' => 'Mohon untuk menjaga kebersihan setiap kamar',
                'ikon' => 'megaphone',
                'created_at' => now(),
            ],
            [
                'judul' => 'Jadwal Perbaikan AC',
                'isi' => 'Perbaikan AC akan dilakukan serentak pada tanggal 31 Oktober 2026',
                'ikon' => 'calendar',
                'created_at' => now(),
            ],
        ]);

        // Tagihan sesuai Figma
        DB::table('tagihans')->insert([
            'user_id' => $karinaId,
            'nomor_kamar' => 'Kamar 1',
            'bulan_tagihan' => 'November 2026',
            'jatuh_tempo' => '2026-11-01',
            'jumlah' => 1300000,
            'metode_pembayaran' => 'Transfer Bank',
            'status_pembayaran' => 'Lunas',
            'created_at' => '2026-11-01 08:00:00',
        ]);

        // Pesan sesuai Figma
        DB::table('pesans')->insert([
            [
                'pengirim_id' => $annisaId,
                'penerima_id' => $petugasId,
                'isi_pesan' => 'Pak jangan lupa wc kamar nomor 7 diperbaiki ya',
                'created_at' => now()->subMinutes(10),
            ],
            [
                'pengirim_id' => $petugasId,
                'penerima_id' => $annisaId,
                'isi_pesan' => 'Baik kak, setelah ini saya perbaiki',
                'created_at' => now()->subMinutes(5),
            ],
            [
                'pengirim_id' => $annisaId,
                'penerima_id' => $petugasId,
                'isi_pesan' => 'Terimakasih pak',
                'created_at' => now(),
            ],
        ]);
    }
}
