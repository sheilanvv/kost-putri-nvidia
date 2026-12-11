@extends('layouts.app')
@section('title', 'Login')

@section('navbar')
@include('components.navbar-public')
@endsection

@section('content')
@php
    $initialRole = old('role', $selectedRole ?? request('role', 'Penyewa'));
    if (!in_array($initialRole, ['Penyewa', 'Petugas', 'Admin'], true)) {
        $initialRole = 'Penyewa';
    }
@endphp

<div class="max-w-7xl mx-auto px-6 py-8 flex items-center justify-center min-h-[75vh]">
    <div x-data="{ role: '{{ $initialRole }}', showPassword: false }"
        class="w-full max-w-md bg-krem border-2 border-marun rounded-3xl shadow-xl overflow-hidden">

        <!-- Header -->
        <div class="pt-8 pb-4 px-8 text-center">
            <div class="flex items-end justify-center gap-1 mb-4">
                <svg class="w-11 h-11 text-marun" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M8 28L32 8L56 28" />
                    <path d="M14 24V54H50V24" />
                    <path d="M26 54V38H38V54" />
                </svg>
                <div class="leading-none -ml-4 mb-1 bg-krem px-1">
                    <span class="block text-[9px] tracking-widest uppercase">kost putri</span>
                    <span class="block text-sm font-semibold tracking-wider">NVIDIA</span>
                </div>
            </div>
            <h2 class="text-3xl font-semibold text-marun">Masuk ke Sistem</h2>
            <p class="text-sm font-sans text-marun/75 mt-1">
                Pilih peran Anda lalu masukkan email dan password
            </p>
        </div>

        <div class="px-8 pb-9 pt-2 space-y-5 font-sans">
            @if($errors->any())
            <div class="p-3.5 rounded-xl bg-red-100 border border-red-400 text-red-800 text-sm text-center">
                {{ $errors->first() }}
            </div>
            @endif

            @if(session('success'))
            <div class="p-3.5 rounded-xl bg-green-100 border border-green-500 text-green-900 text-sm text-center">
                {{ session('success') }}
            </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Pilih Peran (Admin / Petugas / Penyewa) -->
                <div>
                    <label class="block text-sm font-semibold text-marun mb-2">Pilih Peran</label>
                    <input type="hidden" name="role" :value="role">
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([
                            ['value' => 'Penyewa', 'label' => 'Penyewa', 'icon' => 'user'],
                            ['value' => 'Petugas', 'label' => 'Petugas', 'icon' => 'wrench'],
                            ['value' => 'Admin', 'label' => 'Admin', 'icon' => 'shield-check'],
                        ] as $r)
                        <button type="button"
                            @click="role = '{{ $r['value'] }}'"
                            :class="role === '{{ $r['value'] }}'
                                ? 'bg-marun text-krem border-marun shadow-sm'
                                : 'bg-white/60 text-marun border-marun/40 hover:border-marun'"
                            class="border rounded-xl py-2.5 px-2 flex flex-col items-center justify-center gap-1 text-xs font-semibold transition cursor-pointer">
                            <i data-lucide="{{ $r['icon'] }}" class="w-4 h-4"></i>
                            <span>{{ $r['label'] }}</span>
                        </button>
                        @endforeach
                    </div>
                </div>

                <!-- Input Email -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-marun mb-1.5">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                        placeholder="nama@email.com"
                        class="w-full bg-white/80 border border-marun rounded-xl px-4 py-2.5 text-sm text-marun focus:outline-none focus:ring-2 focus:ring-marun/30">
                </div>

                <!-- Input Password -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-marun mb-1.5">Password</label>
                    <div class="relative">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                            placeholder="Masukkan password"
                            class="w-full bg-white/80 border border-marun rounded-xl pl-4 pr-11 py-2.5 text-sm text-marun focus:outline-none focus:ring-2 focus:ring-marun/30">
                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-marun/70 hover:text-marun cursor-pointer"
                            aria-label="Tampilkan atau sembunyikan password">
                            <span x-show="!showPassword"><i data-lucide="eye" class="w-4 h-4"></i></span>
                            <span x-show="showPassword" style="display: none;"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                        </button>
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-marun text-krem py-3 rounded-full text-sm font-semibold hover:opacity-90 transition cursor-pointer shadow-sm">
                    Masuk sebagai <span x-text="role"></span>
                </button>
            </form>

            <!-- Opsi Google OAuth khusus Penyewa -->
            <div x-show="role === 'Penyewa'" class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="flex-1 h-px bg-marun/25"></div>
                    <span class="text-xs text-marun/65 uppercase tracking-wider">atau</span>
                    <div class="flex-1 h-px bg-marun/25"></div>
                </div>

                <a href="{{ route('login.google') }}"
                    class="w-full flex items-center justify-center gap-3 bg-white border border-marun/40 hover:border-marun hover:bg-white/90 text-gray-800 font-semibold py-2.5 px-5 rounded-full text-sm transition shadow-sm">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z" />
                        <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z" />
                        <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z" />
                        <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z" />
                    </svg>
                    <span>Lanjutkan dengan Google</span>
                </a>
            </div>

            <div class="pt-3 border-t border-marun/15 text-center">
                <a href="{{ route('home') }}" class="text-xs font-medium text-marun hover:underline">
                    &larr; Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
@endsection