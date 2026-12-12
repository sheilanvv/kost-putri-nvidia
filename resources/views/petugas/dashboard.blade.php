@extends('layouts.app')
@section('title', 'Dashboard Petugas')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Selamat datang ' . session('petugas_name', 'Petugas'),
        'homeUrl' => route('petugas.dashboard'),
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
<div class="max-w-7xl mx-auto px-6 py-4 space-y-6">
    <!-- 3 Kartu Atas: Total pengelolaan, Dalam proses, Menunggu -->
    <div class="grid grid-cols-3 gap-4 max-w-md">
        <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between">
            <p class="text-xs opacity-80">Total pengelolaan</p>
            <p class="text-3xl font-semibold">{{ $totalPengelolaan }}</p>
        </div>
        <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between">
            <p class="text-xs opacity-80">Dalam proses</p>
            <p class="text-3xl font-semibold">{{ $dalamProses }}</p>
        </div>
        <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between">
            <p class="text-xs opacity-80">Menunggu</p>
            <p class="text-3xl font-semibold">{{ $menunggu }}</p>
        </div>
    </div>

    <!-- Grid Bawah: Tabel Pengaduan Terbaru (Kiri) & Pengaduan Berdasarkan Kategori (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Tabel Pengaduan Terbaru -->
        <div class="lg:col-span-8 border border-marun rounded-xl overflow-hidden">
            <div class="px-4 py-2.5 border-b border-marun flex items-center justify-between font-medium">
                <div class="flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    <span>Pengaduan Terbaru</span>
                </div>
                <a href="{{ route('petugas.riwayat') }}" class="text-xs hover:underline">Lihat Semua &gt;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-center text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-marun">
                            <th class="py-2.5 px-2 border-r border-marun">No</th>
                            <th class="py-2.5 px-2 border-r border-marun">Tanggal</th>
                            <th class="py-2.5 px-2 border-r border-marun">Pelapor</th>
                            <th class="py-2.5 px-2 border-r border-marun">Katagori</th>
                            <th class="py-2.5 px-2 border-r border-marun">Prioritas</th>
                            <th class="py-2.5 px-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-marun">
                        @forelse($pengaduanTerbaru as $i => $p)
                        <tr class="hover:bg-marun/5 cursor-pointer" onclick="window.location='{{ route('petugas.verifikasi', $p->id) }}'">
                            <td class="py-2.5 px-2 border-r border-marun">{{ $i + 1 }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->pelapor }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->kategori }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">
                                @php
                                    $pBg = match($p->prioritas ?? 'Sedang') {
                                        'Tinggi' => 'bg-[#E52B2B] text-white',
                                        'Rendah' => 'bg-[#8DF58C]',
                                        default => 'bg-[#EFE365]',
                                    };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full {{ $pBg }}">{{ $p->prioritas ?? 'Sedang' }}</span>
                            </td>
                            <td class="py-2.5 px-2">
                                @php
                                    $sBg = match($p->status) {
                                        'Selesai' => 'bg-[#8DF58C]',
                                        'Belum diperbaiki' => 'bg-[#E52B2B] text-white',
                                        default => 'bg-[#EFE365]',
                                    };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full {{ $sBg }}">{{ $p->status }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-6 opacity-70">Belum ada data pengaduan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pengaduan Berdasarkan Kategori -->
        <div class="lg:col-span-4 border border-marun rounded-xl p-4">
            <div class="flex items-center gap-2 font-medium pb-3 border-b border-marun mb-4 text-sm">
                <i data-lucide="tag" class="w-4 h-4"></i>
                <span>Pengaduan Berdasarkan Katagori</span>
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs">
                @php
                    $kats = [
                        ['nama' => 'Listrik', 'ikon' => 'zap'],
                        ['nama' => 'Air', 'ikon' => 'droplet'],
                        ['nama' => 'AC', 'ikon' => 'snowflake'],
                        ['nama' => 'Perabotan', 'ikon' => 'armchair'],
                        ['nama' => 'Lainnya', 'ikon' => 'more-horizontal'],
                    ];
                @endphp
                @foreach($kats as $k)
                <div class="border border-marun rounded-xl p-3 flex flex-col justify-between h-24">
                    <i data-lucide="{{ $k['ikon'] }}" class="w-4 h-4"></i>
                    <div>
                        <p class="font-medium">{{ $k['nama'] }}</p>
                        <p class="text-base font-bold">{{ $kategoriCounts[$k['nama']] ?? 0 }}</p>
                        <p class="text-[10px] opacity-75">Pengaduan</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection