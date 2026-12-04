@extends('layouts.app')
@section('title', 'Login')

@section('navbar')
@include('components.navbar-public')
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-12 flex items-center justify-center min-h-[70vh]">
    <div class="w-full max-w-md bg-white border-2 border-marun rounded-3xl shadow-xl overflow-hidden font-sans">
        <!-- Header Google Style -->
        <div class="pt-8 pb-4 px-8 text-center">
            <!-- Logo Google -->
            <div class="flex justify-center mb-4">
                <svg class="w-10 h-10" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z" />
                    <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z" />
                    <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z" />
                    <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z" />
                </svg>
            </div>
            <h2 class="text-2xl font-semibold text-gray-800">Login dengan Google</h2>
            <p class="text-sm text-gray-500 mt-1">Gunakan Akun Google Anda untuk masuk ke <strong>Kost Putri NVIDIA</strong></p>
        </div>

        <div class="px-8 pb-8 pt-2 space-y-5">
            @if($errors->any())
            <div class="p-3 rounded-xl bg-red-50 border border-red-300 text-red-700 text-sm text-center">
                {{ $errors->first() }}
            </div>
            @endif

            <form action="{{ route('login.google.process') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Email atau ponsel</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@gmail.com" required autofocus
                        class="w-full border border-gray-300 rounded-xl px-4 py-3 text-gray-800 focus:outline-none focus:border-marun focus:ring-1 focus:ring-marun">
                </div>

                <div x-data="{ showPass: false }">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Masukkan sandi Anda</label>
                    <div class="relative">
                        <input :type="showPass ? 'text' : 'password'" name="password" placeholder="••••••••" required
                            class="w-full border border-gray-300 rounded-xl px-4 py-3 text-gray-800 focus:outline-none focus:border-marun focus:ring-1 focus:ring-marun">
                        <button type="button" @click="showPass = !showPass"
                            class="absolute right-3 top-3.5 text-xs text-gray-500 hover:text-marun font-medium">
                            <span x-text="showPass ? 'Sembunyikan' : 'Tampilkan'"></span>
                        </button>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="text-sm font-medium text-marun hover:underline">
                        Kembali ke Beranda
                    </a>
                    <button type="submit"
                        class="bg-marun text-krem hover:opacity-95 font-medium py-2.5 px-7 rounded-full transition shadow-sm">
                        Berikutnya
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection