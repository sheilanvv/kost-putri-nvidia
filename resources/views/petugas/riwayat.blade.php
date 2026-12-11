@extends('layouts.app')
@section('title', 'Riwayat Penanganan')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Riwayat Penanganan',
        'menus' => [
            ['label' => 'Dashboard Petugas', 'url' => route('petugas.dashboard')],
            ['label' => 'Verifikasi Pengaduan', 'url' => route('petugas.verifikasi')],
            ['label' => 'Riwayat Penanganan', 'url' => route('petugas.riwayat')],
           ['label' => 'Pesan & Pengumuman', 'url' => route('petugas.pesan_pengumuman')],
            ['label' => 'Keluar / Logout', 'url' => route('petugas.logout')],
        ]
    ])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4">
    @if(session('success'))
        <div class="mb-4 p-3.5 rounded-xl bg-green-200 border border-green-600 text-green-900 font-sans text-sm">
            {{ session('success') }}
        </div>
    @endif

    <!-- Baris Pencarian & Filter Semua Status (Persis Figma) -->
    <form method="GET" action="{{ route('petugas.riwayat') }}" class="flex flex-wrap items-center gap-4 mb-6">
        <div class="relative flex-1 max-w-md">
            <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 opacity-60"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, kategori, atau lokasi..."
                   class="w-full border border-marun bg-transparent rounded-xl pl-10 pr-4 py-2 text-sm focus:outline-none">
        </div>

        <div>
            <select name="status" onchange="this.form.submit()"
                    class="border border-marun bg-transparent rounded-xl px-4 py-2 text-sm focus:outline-none cursor-pointer">
                <option value="Semua Status" {{ request('status') === 'Semua Status' ? 'selected' : '' }}>Semua Status</option>
                <option value="Selesai" {{ request('status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="Dalam Perbaikan" {{ request('status') === 'Dalam Perbaikan' ? 'selected' : '' }}>Sedang diperbaiki</option>
                <option value="Belum diperbaiki" {{ request('status') === 'Belum diperbaiki' ? 'selected' : '' }}>Belum diperbaiki</option>
            </select>
        </div>
    </form>

    <!-- Tabel Riwayat Penanganan -->
    <div class="border border-marun rounded-xl overflow-visible">
        <table class="w-full text-center border-collapse text-sm">
            <thead>
                <tr class="border-b border-marun text-base">
                    <th class="py-3 px-3 border-r border-marun font-normal">No</th>
                    <th class="py-3 px-3 border-r border-marun font-normal">Tanggal</th>
                    <th class="py-3 px-3 border-r border-marun font-normal">Nama</th>
                    <th class="py-3 px-3 border-r border-marun font-normal">Katagori</th>
                    <th class="py-3 px-3 border-r border-marun font-normal">Lokasi Kerusakan</th>
                    <th class="py-3 px-3 font-normal">Status (Klik untuk Ubah)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-marun">
                @forelse($riwayat as $i => $item)
                <tr class="hover:bg-marun/5">
                    <td class="py-3 px-3 border-r border-marun">{{ $i + 1 }}</td>
                    <td class="py-3 px-3 border-r border-marun">{{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('j F Y') }}</td>
                    <td class="py-3 px-3 border-r border-marun">
                        <a href="{{ route('petugas.verifikasi', $item->id) }}" class="hover:underline font-medium" title="Klik untuk buka detail verifikasi">
                            {{ $item->pelapor }}
                        </a>
                    </td>
                    <td class="py-3 px-3 border-r border-marun">{{ $item->kategori }}</td>
                    <td class="py-3 px-3 border-r border-marun">{{ $item->lokasi }}</td>
                    <td class="py-3 px-3">
                        @php
                            $badgeClass = match($item->status) {
                                'Selesai' => 'bg-[#8DF58C] text-black',
                                'Belum diperbaiki' => 'bg-[#E52B2B] text-white',
                                default => 'bg-[#EFE365] text-black',
                            };
                        @endphp

                        <!-- Tombol Dropdown Interaktif untuk Ubah Status Penanganan -->
                        <div class="relative inline-block" x-data="{ openStatus: false }">
                            <button type="button" @click="openStatus = !openStatus"
                                    class="px-4 py-1 rounded-full text-xs font-medium shadow-sm hover:opacity-90 transition cursor-pointer inline-flex items-center gap-1.5 {{ $badgeClass }}">
                                <span>{{ $item->status === 'Dalam Perbaikan' ? 'Sedang diperbaiki' : $item->status }}</span>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                            </button>

                            <div x-show="openStatus" @click.away="openStatus = false"
                                 class="absolute right-0 mt-1.5 w-44 bg-krem border border-marun rounded-xl shadow-lg z-30 overflow-hidden text-left text-xs"
                                 style="display: none;">
                                <form action="{{ route('petugas.riwayat.status', $item->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" name="status" value="Selesai"
                                            class="w-full px-3.5 py-2 hover:bg-[#8DF58C]/40 flex items-center gap-2 cursor-pointer">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#8DF58C] border border-black/30"></span>
                                        <span>Selesai</span>
                                    </button>
                                    <button type="submit" name="status" value="Dalam Perbaikan"
                                            class="w-full px-3.5 py-2 hover:bg-[#EFE365]/40 flex items-center gap-2 border-t border-marun/20 cursor-pointer">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#EFE365] border border-black/30"></span>
                                        <span>Sedang diperbaiki</span>
                                    </button>
                                    <button type="submit" name="status" value="Belum diperbaiki"
                                            class="w-full px-3.5 py-2 hover:bg-[#E52B2B]/20 flex items-center gap-2 border-t border-marun/20 cursor-pointer">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#E52B2B] border border-black/30"></span>
                                        <span>Belum diperbaiki</span>
                                    </button>
                                </form>
                                <a href="{{ route('petugas.verifikasi', $item->id) }}"
                                   class="block px-3.5 py-2 bg-marun text-krem text-center font-medium hover:opacity-90">
                                    Detail & Upload Bukti &rarr;
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-6 opacity-70">Belum ada riwayat penanganan pengaduan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection