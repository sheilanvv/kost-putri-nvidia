@extends('layouts.app')
@section('title', 'Login')

@section('navbar')
@include('components.navbar-public')
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-12 flex items-center justify-center min-h-[70vh]">
    <div class="w-full max-w-md bg-white border-2 border-marun rounded-3xl shadow-xl overflow-hidden font-sans">
        <!-- Header -->
        <div class="pt-10 pb-4 px-8 text-center">
            <h2 class="text-2xl font-bold text-marun">Selamat Datang</h2>
            <p class="text-sm text-gray-600 mt-2">
                Masuk menggunakan Akun Google Anda untuk mengakses <strong>Kost Putri NVIDIA</strong>
            </p>
        </div>

        <div class="px-8 pb-10 pt-4 space-y-5">
            @if($errors->any())
            <div class="p-3 rounded-xl bg-red-50 border border-red-300 text-red-700 text-sm text-center">
                {{ $errors->first() }}
            </div>
            @endif

            <!-- Tombol Resmi Redirect ke Google OAuth -->
            <a href="{{ route('login.google') }}"
                class="w-full flex items-center justify-center gap-3 bg-white border-2 border-gray-300 hover:border-marun hover:bg-gray-50 text-gray-800 font-semibold py-3.5 px-6 rounded-2xl transition shadow-sm">
                <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z" />
                    <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z" />
                    <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z" />
                    <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z" />
                </svg>
                <span>Lanjutkan dengan Google</span>
            </a>

            <div class="pt-4 border-t border-gray-100 text-center">
                <a href="{{ route('home') }}" class="text-sm font-medium text-marun hover:underline">
                    &larr; Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
@endsection