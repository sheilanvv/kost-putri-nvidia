@extends('layouts.app')
@section('title', 'Login Admin')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md border-2 border-marun rounded-3xl p-8 bg-krem shadow-sm">
        <!-- Logo Kost Putri NVIDIA -->
        <a href="{{ route('home') }}" class="flex items-end justify-center gap-1 mb-6">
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

        <h1 class="text-3xl font-normal text-center text-marun mb-1">Login Admin</h1>
        <p class="text-sm text-center text-marun/75 mb-6">Masukkan email dan password khusus Admin</p>

        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-red-100 border border-red-400 text-red-800 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-marun mb-1">Email Admin</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="admin@kostnvidia.com"
                    class="w-full bg-transparent border border-marun rounded-xl px-4 py-2.5 text-marun focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-marun mb-1">Password</label>
                <input type="password" name="password" required
                    placeholder="••••••••"
                    class="w-full bg-transparent border border-marun rounded-xl px-4 py-2.5 text-marun focus:outline-none">
            </div>

            <button type="submit"
                class="w-full bg-marun text-krem py-3 rounded-full text-lg font-medium hover:opacity-90 transition cursor-pointer mt-2">
                Masuk ke Dashboard Admin
            </button>
        </form>

        <div class="text-center mt-5">
            <a href="{{ route('home') }}" class="text-xs text-marun/75 hover:underline">
                &larr; Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
@endsection