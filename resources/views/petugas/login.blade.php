@extends('layouts.app')
@section('title', 'Login Petugas')

@section('content')
<div class="min-h-[82vh] flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md border-2 border-marun rounded-3xl p-8 bg-krem shadow-sm">
        <div class="text-center mb-7">
            <div class="w-16 h-16 rounded-full bg-marun text-krem flex items-center justify-center mx-auto mb-4">
                <i data-lucide="wrench" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-marun">Login Petugas Kost</h1>
            <p class="text-sm text-marun/75 mt-1">Kost Putri NVIDIA — Panel Operasional Petugas</p>
        </div>

        @if($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-[#E52B2B]/15 border border-[#E52B2B] text-marun text-sm">
            {{ $errors->first() }}
        </div>
        @endif

        <form action="{{ route('petugas.login.post') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block font-medium text-marun mb-1.5">Email Petugas</label>
                <input type="email" name="email" value="{{ old('email', 'petugasharto@kostnvidia.com') }}" required
                    placeholder="petugasharto@kostnvidia.com"
                    class="w-full bg-white/80 border border-marun rounded-xl px-4 py-2.5 text-marun focus:outline-none">
            </div>

            <div>
                <label class="block font-medium text-marun mb-1.5">Password</label>
                <input type="password" name="password" required placeholder="Masukkan password petugas"
                    class="w-full bg-white/80 border border-marun rounded-xl px-4 py-2.5 text-marun focus:outline-none">
            </div>

            <button type="submit" class="w-full bg-marun text-krem py-3 rounded-xl font-medium text-base hover:opacity-90 transition cursor-pointer mt-2">
                Masuk sebagai Petugas
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-marun/20 text-center text-xs text-marun/75 space-x-3">
            <a href="{{ route('home') }}" class="hover:underline">&larr; Kembali ke Beranda</a>
            <span>•</span>
            <a href="{{ route('login') }}" class="hover:underline">Login Penyewa (Google)</a>
        </div>
    </div>
</div>
@endsection