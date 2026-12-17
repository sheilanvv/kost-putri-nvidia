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
<div class="max-w-7xl mx-auto px-6 py-4 space-y-6 text-marun">
    <!-- 3 Kartu Atas: Total pengelolaan, Dalam proses, Menunggu -->
    <div class="grid grid-cols-3 gap-4 max-w-md">
        <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between bg-krem">
            <p class="text-xs opacity-80">Total pengelolaan</p>
            <p class="text-3xl font-semibold">{{ $totalPengelolaan }}</p>
        </div>
        <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between bg-krem">
            <p class="text-xs opacity-80">Dalam proses</p>
            <p class="text-3xl font-semibold">{{ $dalamProses }}</p>
        </div>
        <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between bg-krem">
            <p class="text-xs opacity-80">Menunggu</p>
            <p class="text-3xl font-semibold">{{ $menunggu }}</p>
        </div>
    </div>

    <!-- Grid Bawah: Tabel Pengaduan Terbaru (Kiri) & Pengaduan Berdasarkan Kategori (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Tabel Pengaduan Terbaru -->
        <div class="lg:col-span-8 border border-marun rounded-2xl overflow-hidden bg-krem">
            <div class="px-4 py-3 border-b border-marun bg-marun/[0.04] flex items-center justify-between font-medium">
                <div class="flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    <span>Pengaduan Terbaru</span>
                </div>
                <a href="{{ route('petugas.riwayat') }}" class="text-xs hover:underline">Lihat Semua &gt;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-center text-xs text-marun border-collapse">
                    <thead>
                        <tr class="border-b border-marun bg-marun/[0.02]">
                            <th class="py-2.5 px-2 border-r border-marun font-semibold">No</th>
                            <th class="py-2.5 px-2 border-r border-marun font-semibold">Tanggal</th>
                            <th class="py-2.5 px-2 border-r border-marun font-semibold">Pelapor</th>
                            <th class="py-2.5 px-2 border-r border-marun font-semibold">Kategori</th>
                            <th class="py-2.5 px-2 border-r border-marun font-semibold">Prioritas</th>
                            <th class="py-2.5 px-2 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pengaduanTerbaru as $i => $p)
                        <tr class="border-b border-marun last:border-b-0 hover:bg-marun/5 cursor-pointer transition" onclick="window.location='{{ route('petugas.verifikasi', $p->id) }}'">
                            <td class="py-2.5 px-2 border-r border-marun">{{ $i + 1 }}</td>
                            <td class="py-2.5 px-2 border-r border-marun whitespace-nowrap">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->pelapor }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->kategori }}</td>
                            <td class="py-2.5 px-2 border-r border-marun whitespace-nowrap">
                                @php
                                $pBg = match($p->prioritas ?? 'Sedang') {
                                'Tinggi' => 'bg-[#E52B2B] text-white',
                                'Rendah' => 'bg-[#8DF58C] text-marun',
                                default => 'bg-[#EFE365] text-marun',
                                };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full font-medium inline-block {{ $pBg }}">{{ $p->prioritas ?? 'Sedang' }}</span>
                            </td>
                            <td class="py-2.5 px-2 whitespace-nowrap">
                                @php
                                $sBg = match($p->status) {
                                'Selesai' => 'bg-[#8DF58C] text-marun',
                                'Belum diperbaiki' => 'bg-[#E52B2B] text-white',
                                default => 'bg-[#EFE365] text-marun',
                                };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full font-medium inline-block {{ $sBg }}">{{ $p->status }}</span>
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
        <div class="lg:col-span-4 border border-marun rounded-2xl p-4 bg-krem">
            <div class="flex items-center gap-2 font-medium pb-3 border-b border-marun mb-4 text-sm">
                <i data-lucide="tag" class="w-4 h-4"></i>
                <span>Pengaduan Berdasarkan Kategori</span>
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