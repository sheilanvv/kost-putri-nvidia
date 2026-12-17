@extends('layouts.app')
@section('title', 'Home')

@section('navbar')
    @include('components.navbar-public')
@endsection

@section('content')
@php
    $fasilitasTampil = !empty($fasilitasAktif) ? $fasilitasAktif : [
        ['nama' => 'AC', 'ikon' => 'air-vent'],
        ['nama' => 'Dapur Bersama', 'ikon' => 'utensils'],
        ['nama' => 'Kasur', 'ikon' => 'bed-single'],
        ['nama' => 'Kamar Mandi dalam', 'ikon' => 'bath'],
        ['nama' => 'Lemari', 'ikon' => 'door-closed'],
        ['nama' => 'Listrik Per Kamar', 'ikon' => 'zap'],
        ['nama' => 'Meja', 'ikon' => 'table'],
        ['nama' => 'Wifi', 'ikon' => 'wifi'],
        ['nama' => 'Cermin', 'ikon' => 'flip-horizontal-2'],
    ];
@endphp

<div class="max-w-7xl mx-auto px-3 sm:px-6 py-4 sm:py-6">
    <!-- Atas: Foto Kost & Daftar Fasilitas -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 lg:gap-10 items-center">
        <!-- Foto Kost Rounded -->
        <div class="lg:col-span-6">
            <img src="https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80"
                 alt="Kost Putri NVIDIA"
                 class="w-full h-56 sm:h-72 object-cover rounded-[1.5rem] sm:rounded-[2rem] shadow-md border border-marun/20">
        </div>

        <!-- Fasilitas -->
        <div class="lg:col-span-6">
            <h2 class="text-xl sm:text-2xl mb-3 sm:mb-5 font-semibold">Fasilitas :</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 sm:gap-y-4 gap-x-4 sm:gap-x-8 text-base sm:text-lg">
                @forelse($fasilitasTampil as $f)
                    @php
                        $namaFasilitas = is_array($f) ? ($f['nama'] ?? '-') : ($f->nama ?? '-');
                        $ikonFasilitas = is_array($f) ? ($f['ikon'] ?? 'sparkles') : ($f->ikon ?? 'sparkles');
                    @endphp
                    <div class="flex items-center gap-3">
                        <i data-lucide="{{ $ikonFasilitas }}" class="w-5 h-5 shrink-0"></i>
                        <span>{{ $namaFasilitas }}</span>
                    </div>
                @empty
                    <p class="col-span-full text-sm text-marun/70">Belum ada fasilitas aktif yang ditampilkan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Paragraf Deskripsi Kost -->
    <p class="mt-6 sm:mt-8 text-base md:text-lg leading-relaxed text-left sm:text-justify">
        Kost Putri Nvidia merupakan kost nyaman dan aman di kawasan Gamping Sleman yang berlokasi sangat strategis dekat dengan Kampus Terpadu UMY, Universitas Alma Ata, UNISA, serta RS PKU Muhammadiyah Gamping. Mengusung lingkungan yang tenang, bersih, dan kondusif untuk belajar maupun beristirahat, kost putri ini menawarkan kamar-kamar siap huni berfasilitas lengkap seperti tempat tidur, lemari, meja belajar, sirkulasi udara yang segar, hingga koneksi Wi-Fi kencang untuk menunjang aktivitas akademik harian. Selain itu, penghuni juga dapat menikmati fasilitas bersama yang terawat seperti dapur, area cuci jemur, serta area parkir kendaraan yang aman dan terlindungi, menjadikannya pilihan tempat tinggal ideal yang praktis, ramah, dan memberikan rasa nyaman serasa di rumah sendiri.
    </p>
</div>
@endsection

@section('footer')
<footer class="bg-marun text-krem rounded-t-[1.5rem] sm:rounded-t-[2rem] mt-8">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 py-6 sm:py-7 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-6">
            <!-- Logo Putih/Krem -->
            <div class="flex items-end gap-1 shrink-0">
                <svg class="w-11 h-11 sm:w-12 sm:h-12 text-krem" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M8 28L32 8L56 28" />
                    <path d="M14 24V54H50V24" />
                    <path d="M26 54V38H38V54" />
                </svg>
                <div class="leading-none -ml-4 mb-1 bg-marun px-1">
                    <span class="block text-[9px] tracking-widest uppercase">kost putri</span>
                    <span class="block text-sm font-semibold tracking-wider">NVIDIA</span>
                </div>
            </div>

            <div class="text-sm leading-snug max-w-md">
                <p class="font-semibold text-base mb-1">Alamat Kost :</p>
                <p>58V9+MH6, Jl. Gamping Tengah, Gamping Tengah, Ambarketawang, Kec. Gamping, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55294</p>
            </div>
        </div>

        <div class="text-sm sm:text-base shrink-0">
            <p class="font-semibold">Kontak yang bisa dihubungi :</p>
            <p class="text-base sm:text-lg tracking-wider mt-1">085702372226</p>
        </div>
    </div>
</footer>
@endsection