@extends('layouts.app')
@section('title', 'Pengaduan')

@section('navbar')
@if(!session('penyewa_verified_id'))
{{-- Navbar Pertama: Sebelum Kode Unik Dimasukkan (Persis Gambar Kiri Figma) --}}
@include('components.navbar-public')
@else
{{-- Navbar Kedua: Setelah Kode Unik Terverifikasi (Persis Gambar Kanan Figma) --}}
<header class="w-full max-w-7xl mx-auto px-6 pt-6 pb-4 flex flex-wrap items-center justify-between gap-4">
    <!-- Logo Rumah + Teks Kost Putri NVIDIA -->
    <a href="{{ route('home') }}" class="flex items-end gap-1">
        <svg class="w-12 h-12 text-marun" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M8 28L32 8L56 28" />
            <path d="M14 24V54H50V24" />
            <path d="M26 54V38H38V54" />
        </svg>
        <div class="leading-none -ml-4 mb-1 bg-krem px-1">
            <span class="block text-[9px] tracking-widest uppercase">kost putri</span>
            <span class="block text-sm font-semibold tracking-wider">NVIDIA</span>
        </div>
    </a>

    <!-- Pill Navigation Tengah: FORM PENGADUAN & CEK UPDATE -->
    <nav class="bg-marun text-krem px-6 py-2.5 rounded-full flex items-center gap-6 md:gap-12 text-xl md:text-2xl tracking-wide shadow-sm">
        <a href="{{ route('pengaduan.cek', ['tab' => 'form']) }}"
            class="px-5 py-0.5 rounded-full transition {{ request('tab', 'form') === 'form' ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            FORM PENGADUAN
        </a>
        <a href="{{ route('pengaduan.cek', ['tab' => 'update']) }}"
            class="px-5 py-0.5 rounded-full transition {{ request('tab') === 'update' ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            CEK UPDATE
        </a>
    </nav>

    <!-- Tombol Kanan: Login / Keluar Sesi Pengaduan -->
    <div class="flex items-center gap-2">
        <a href="{{ route('login') }}"
            class="bg-marun text-krem px-7 py-2.5 rounded-full flex items-center gap-3 text-2xl hover:opacity-90 transition shadow-sm">
            <i data-lucide="user" class="w-6 h-6"></i>
            <span>{{ session('penyewa_verified_nama') ?? 'login' }}</span>
        </a>
        <a href="{{ route('pengaduan.reset') }}" title="Ganti Kode ID Penyewa"
            class="border border-marun text-marun p-2.5 rounded-full hover:bg-marun hover:text-krem transition">
            <i data-lucide="log-out" class="w-5 h-5"></i>
        </a>
    </div>
</header>
@endif
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-8">
    @if(!session('penyewa_verified_id'))
    <!-- LAYAR 1: KOTAK MARUN MASUKAN ID PENYEWA (KODE UNIK) -->
    <div class="flex items-center justify-center min-h-[58vh]">
        <form action="{{ route('pengaduan.verify') }}" method="POST"
            class="bg-marun text-krem w-full max-w-xl rounded-xl p-12 shadow-lg flex flex-col justify-between min-h-[270px]">
            @csrf
            <div class="mt-8">
                <input type="text" name="kode_penyewa" placeholder="Masukan ID Penyewa" required autofocus
                    class="w-full bg-transparent border-b border-krem/60 text-center text-3xl text-krem placeholder-krem/60 focus:outline-none pb-2 tracking-wider">
                @error('kode_penyewa')
                <p class="text-red-300 text-center mt-3 text-base font-sans">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex justify-end mt-8">
                <button type="submit" class="bg-krem text-marun px-8 py-1.5 rounded-lg text-2xl font-medium hover:opacity-90 transition">
                    Kirim
                </button>
            </div>
        </form>
    </div>
    @else
    <!-- LAYAR 2: FORM PENGADUAN & CEK UPDATE -->
    @if(request('tab', 'form') === 'form')
    @if(session('pengaduan_terkirim'))
    <!-- Layar Sukses Centang Besar -->
    <div class="flex flex-col items-center justify-center py-16 text-center">
        <div class="w-28 h-28 rounded-full border-4 border-black flex items-center justify-center mb-6">
            <i data-lucide="check" class="w-16 h-16 text-black stroke-[3]"></i>
        </div>
        <p class="text-3xl max-w-lg leading-snug">
            Pengaduan anda telah terkirim. mohon tunggu respon dari petugas. Terimakasih!
        </p>
        <a href="{{ route('pengaduan.cek', ['tab' => 'update']) }}"
            class="mt-6 bg-marun text-krem px-8 py-2 rounded-full text-xl hover:opacity-90 transition">
            Cek Update Pengaduan
        </a>
    </div>
    @else
    <div class="mb-6">
        <h2 class="text-4xl font-normal">Buat Pengaduan</h2>
        <p class="text-sm opacity-80">Laporkan kerusakan fasilitas kost dengan detail yang jelas agar dapat ditangani</p>
    </div>

    <form action="{{ route('pengaduan.store') }}" method="POST" enctype="multipart/form-data"
        class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        @csrf
        <div class="lg:col-span-6 space-y-5 text-xl">
            <div>
                <label class="block mb-1">Kategori Kerusakan<span class="text-red-600">*</span></label>
                <select name="kategori" required class="w-full bg-transparent border border-marun rounded-lg px-4 py-2.5 focus:outline-none">
                    <option value="" disabled selected>Kategori Kerusakan</option>
                    <option value="AC">AC</option>
                    <option value="Air">Air</option>
                    <option value="Listrik">Listrik</option>
                    <option value="Perabotan">Perabotan</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block mb-1">Lokasi Kerusakan <span class="text-red-600">*</span></label>
                <input type="text" name="lokasi" value="{{ session('penyewa_verified_kamar') }}" placeholder="Lokasi Kerusakan" required
                    class="w-full bg-transparent border border-marun rounded-lg px-4 py-2.5 focus:outline-none">
            </div>
            <div>
                <label class="block mb-1">Deskripsi Kerusakan <span class="text-red-600">*</span></label>
                <input type="text" name="deskripsi" placeholder="Jelaskan kerusakan yang dialami" required
                    class="w-full bg-transparent border border-marun rounded-lg px-4 py-2.5 focus:outline-none">
            </div>
        </div>

        <!-- Area Klik Untuk Mengunggah Foto -->
        <div class="lg:col-span-6 flex flex-col items-center" x-data="{ fileName: '' }">
            <label class="w-full h-64 border border-marun rounded-xl flex flex-col items-center justify-center cursor-pointer hover:bg-marun/5 transition p-4 text-center">
                <i data-lucide="cloud-upload" class="w-12 h-12 mb-2 text-marun"></i>
                <span class="font-sans font-semibold text-sm tracking-wide uppercase" x-text="fileName ? fileName : 'KLIK UNTUK MENGUNGGAH FOTO'"></span>
                <span class="font-sans text-xs opacity-70 mt-1">Format JPG atau PNG</span>
                <input type="file" name="foto_kerusakan" accept="image/png, image/jpeg" class="hidden"
                    @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
            </label>

            <div class="flex gap-4 mt-6">
                <a href="{{ route('pengaduan.reset') }}" class="border border-marun px-10 py-2 rounded-xl text-xl hover:bg-marun/5 transition">Batal</a>
                <button type="submit" class="bg-marun text-krem px-10 py-2 rounded-xl text-xl hover:opacity-90 transition">Kirim</button>
            </div>
        </div>
    </form>
    @endif
    @else
    <!-- TAB CEK UPDATE -->
    <div class="overflow-x-auto border border-marun">
        <table class="w-full text-center border-collapse text-lg">
            <thead>
                <tr class="border-b border-marun bg-marun/5">
                    <th class="py-3 px-4 border-r border-marun">No</th>
                    <th class="py-3 px-4 border-r border-marun">Tanggal</th>
                    <th class="py-3 px-4 border-r border-marun">Pelapor</th>
                    <th class="py-3 px-4 border-r border-marun">Deskripsi Kerusakan</th>
                    <th class="py-3 px-4 border-r border-marun">Lokasi Kerusakan</th>
                    <th class="py-3 px-4">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-marun">
                @foreach($pengaduans as $index => $item)
                <tr>
                    <td class="py-3 px-4 border-r border-marun">{{ $index + 1 }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y') }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $item->user->name ?? 'Penyewa' }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $item->deskripsi }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $item->lokasi }}</td>
                    <td class="py-3 px-4">
                        @php
                        $badgeColor = match($item->status) {
                        'Selesai' => 'bg-[#8DF58C] text-marun',
                        'Belum diperbaiki' => 'bg-[#E52B2B] text-marun',
                        default => 'bg-[#EFE365] text-marun',
                        };
                        @endphp
                        <span class="px-4 py-1 rounded-full text-base font-medium {{ $badgeColor }}">
                            {{ $item->status }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @endif
</div>
@endsection