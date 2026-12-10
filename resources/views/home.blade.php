@extends('layouts.app')
@section('title', 'Home')

@section('navbar')
    @include('components.navbar-public')
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-6">
    <!-- Atas: Foto Kost & Daftar Fasilitas 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <!-- Foto Kost Rounded -->
        <div class="lg:col-span-6">
            <img src="https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80"
                alt="Kost Putri NVIDIA"
                class="w-full h-72 object-cover rounded-[2rem] shadow-md border border-marun/20">
        </div>

        <!-- Fasilitas -->
        <div class="lg:col-span-6">
            <h2 class="text-2xl mb-5 font-medium">Failitas :</h2>
            <div class="grid grid-cols-2 gap-y-4 gap-x-8 text-lg">
                <div class="flex items-center gap-3"><i data-lucide="air-vent" class="w-5 h-5"></i> AC</div>
                <div class="flex items-center gap-3"><i data-lucide="utensils" class="w-5 h-5"></i> Dapur Bersama</div>
                <div class="flex items-center gap-3"><i data-lucide="bed-single" class="w-5 h-5"></i> Kasur</div>
                <div class="flex items-center gap-3"><i data-lucide="bath" class="w-5 h-5"></i> Kamar Mandi dalam</div>
                <div class="flex items-center gap-3"><i data-lucide="door-closed" class="w-5 h-5"></i> Lemari</div>
                <div class="flex items-center gap-3"><i data-lucide="zap" class="w-5 h-5"></i> Listrik Per Kamar</div>
                <div class="flex items-center gap-3"><i data-lucide="table" class="w-5 h-5"></i> Meja</div>
                <div class="flex items-center gap-3"><i data-lucide="wifi" class="w-5 h-5"></i> Wifi</div>
                <div class="flex items-center gap-3"><i data-lucide="flip-horizontal-2" class="w-5 h-5"></i> Cermin</div>
            </div>
        </div>
    </div>

    <!-- Paragraf Deskripsi Kost -->
    <p class="mt-8 text-base md:text-lg leading-relaxed text-justify">
        Kost Putri Nvidia merupakan kost nyaman dan aman di kawasan Gamping Sleman yang berlokasi sangat strategis dekat dengan Kampus Terpadu UMY, Universitas Alma Ata, UNISA, serta RS PKU Muhammadiyah Gamping. Mengusung lingkungan yang tenang, bersih, dan kondusif untuk belajar maupun beristirahat, kost putri ini menawarkan kamar-kamar siap huni berfasilitas lengkap seperti tempat tidur, lemari, meja belajar, sirkulasi udara yang segar, hingga koneksi Wi-Fi kencang untuk menunjang aktivitas akademik harian. Selain itu, penghuni juga dapat menikmati fasilitas bersama yang terawat seperti dapur, area cuci jemur, serta area parkir kendaraan yang aman dan terlindungi, menjadikannya pilihan tempat tinggal ideal yang praktis, ramah, dan memberikan rasa nyaman serasa di rumah sendiri.
    </p>
</div>
@endsection

@section('footer')
<footer class="bg-marun text-krem rounded-t-[2rem] mt-8">
    <div class="max-w-7xl mx-auto px-8 py-7 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div class="flex items-center gap-6">
            <!-- Logo Putih/Krem -->
            <div class="flex items-end gap-1">
                <svg class="w-12 h-12 text-krem" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5">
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
                <p>58V9+MH6, Jl. Gamping Tengah, Gamping Tengah, Ambarketawang, Kec. Gamping, Kabupaten Sleman, Daerah Istimewa Yogyakarta, Gamping Tengah, Ambarketawang, Kec. Gamping, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55294</p>
            </div>
        </div>

        <div class="text-base">
            <p class="font-semibold">Kontak yang bisa dihubungi :</p>
            <p class="text-lg tracking-wider mt-1">085702372226</p>
        </div>
    </div>
</footer>
@endsection