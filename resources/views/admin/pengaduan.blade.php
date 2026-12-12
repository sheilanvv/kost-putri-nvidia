@extends('layouts.app')
@section('title', 'Data Pengaduan')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Data Pengaduan', 
        'homeUrl' => route('admin.dashboard'),
        'menus' => [
            ['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')],
            ['label' => 'Data Pengguna', 'url' => route('admin.pengguna')],
            ['label' => 'Kelola Data Kost', 'url' => route('admin.kelola_kost')],
            ['label' => 'Data Pengaduan', 'url' => route('admin.pengaduan')],
            ['label' => 'Data Transaksi', 'url' => route('admin.transaksi')],
            ['label' => 'Verifikasi Booking', 'url' => route('admin.booking')],
            ['label' => 'Pengumuman & Pesan', 'url' => route('admin.pengumuman')],
            ['label' => 'Keluar / Logout', 'url' => route('admin.logout')],
        ]
    ])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4 space-y-5">
    <!-- Filter & Pencarian -->
    <form method="GET" action="{{ route('admin.pengaduan') }}" class="flex flex-col sm:flex-row gap-3 justify-between">
        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Cari pelapor, deskripsi, atau lokasi..."
            class="border border-marun rounded-full px-5 py-2.5 text-sm bg-transparent text-marun w-full sm:w-80 focus:outline-none">

        <div class="flex gap-2">
            <select name="status" onchange="this.form.submit()"
                class="border border-marun rounded-full px-5 py-2.5 text-sm bg-krem text-marun focus:outline-none cursor-pointer">
                @foreach(['Semua Status', 'Belum diperbaiki', 'Dalam Perbaikan', 'Selesai'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-marun text-krem px-6 py-2.5 rounded-full text-sm hover:opacity-90 cursor-pointer">
                Cari
            </button>
        </div>
    </form>

    <!-- Tabel Data Pengaduan -->
    <div class="border border-marun rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="border-b border-marun bg-marun/[0.04] text-marun">
                        <th class="py-3 px-3 border-r border-marun text-center font-medium w-12">No</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Tanggal</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Pelapor</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Kategori</th>
                        <th class="py-3 px-4 border-r border-marun text-left font-medium">Deskripsi Kerusakan</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Lokasi</th>
                        <th class="py-3 px-4 text-center font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-marun">
                    @forelse($pengaduans as $i => $p)
                    <tr class="hover:bg-marun/[0.02] transition">
                        <td class="py-3.5 px-3 border-r border-marun text-center">{{ $i + 1 }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center whitespace-nowrap">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center font-medium whitespace-nowrap">{{ $p->pelapor }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">{{ $p->kategori }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-left">{{ $p->deskripsi }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center whitespace-nowrap">{{ $p->lokasi }}</td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            @php
                                $bg = match($p->status) {
                                    'Selesai' => 'bg-[#8DF58C] text-marun',
                                    'Belum diperbaiki' => 'bg-[#E52B2B] text-white',
                                    default => 'bg-[#EFE365] text-marun',
                                };
                            @endphp
                            <span class="px-3.5 py-1 rounded-full text-xs font-medium inline-block {{ $bg }}">{{ $p->status }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-marun/70">Belum ada data pengaduan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection