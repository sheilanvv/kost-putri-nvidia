@extends('layouts.app')
@section('title', 'Dashboard Petugas')

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Selamat datang Petugas',
'menus' => [
['label' => 'Verifikasi Pengaduan', 'url' => route('petugas.dashboard')],
['label' => 'Riwayat Penanganan', 'url' => route('petugas.dashboard')],
['label' => 'Pesan dan pengumuman', 'url' => route('petugas.dashboard')],
['label' => 'Keluar / Logout', 'url' => route('logout')],
]
])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4 space-y-6">
    <!-- 3 Kartu Statistik Atas (Persis Figma Dashboard Petugas) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-2xl">
        <div class="border border-marun rounded-xl p-4 flex flex-col justify-between h-32">
            <p class="text-sm opacity-80">Total pengelolaan</p>
            <p class="text-4xl font-semibold">{{ $totalPengelolaan }}</p>
        </div>
        <div class="border border-marun rounded-xl p-4 flex flex-col justify-between h-32">
            <p class="text-sm opacity-80">Dalam proses</p>
            <p class="text-4xl font-semibold">{{ $dalamProses }}</p>
        </div>
        <div class="border border-marun rounded-xl p-4 flex flex-col justify-between h-32">
            <p class="text-sm opacity-80">Menunggu</p>
            <p class="text-4xl font-semibold">{{ $menunggu }}</p>
        </div>
    </div>

    <!-- Bawah: Tabel Pengaduan Terbaru (Dengan Kolom Prioritas) + Kategori -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Kiri: Tabel Pengaduan Terbaru -->
        <div class="lg:col-span-8 border border-marun rounded-xl overflow-hidden">
            <div class="px-4 py-2.5 border-b border-marun flex items-center gap-2 font-medium text-lg">
                <i data-lucide="file-text" class="w-5 h-5"></i>
                <span>Pengaduan Terbaru</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-center text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-marun">
                            <th class="py-2 px-2 border-r border-marun">No</th>
                            <th class="py-2 px-2 border-r border-marun">Tanggal</th>
                            <th class="py-2 px-2 border-r border-marun">Pelapor</th>
                            <th class="py-2 px-2 border-r border-marun">Katagori</th>
                            <th class="py-2 px-2 border-r border-marun">Prioritas</th>
                            <th class="py-2 px-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-marun">
                        @foreach($pengaduanTerbaru as $i => $p)
                        <tr>
                            <td class="py-2 px-2 border-r border-marun">{{ $i + 1 }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ $p->pelapor ?? '-' }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ $p->kategori }}</td>
                            <td class="py-2 px-2 border-r border-marun">
                                @php
                                $prioBg = match($p->prioritas) {
                                'Tinggi' => 'bg-[#E52B2B]',
                                'Rendah' => 'bg-[#8DF58C]',
                                default => 'bg-[#EFE365]',
                                };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full text-xs {{ $prioBg }}">{{ $p->prioritas }}</span>
                            </td>
                            <td class="py-2 px-2">
                                @php
                                $statusBg = match($p->status) {
                                'Selesai' => 'bg-[#8DF58C]',
                                'Belum diperbaiki' => 'bg-[#E52B2B]',
                                default => 'bg-[#EFE365]',
                                };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full text-xs {{ $statusBg }}">{{ $p->status }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kanan: Pengaduan Berdasarkan Kategori -->
        <div class="lg:col-span-4 border border-marun rounded-xl p-4">
            <div class="flex items-center gap-2 font-medium text-lg mb-4">
                <i data-lucide="tag" class="w-5 h-5"></i>
                <span>Pengaduan Berdasarkan Kategori</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
                @foreach(['Listrik' => 'zap', 'Air' => 'droplet', 'AC' => 'snowflake', 'Perabotan' => 'armchair', 'Lainnya' => 'more-horizontal'] as $kat => $ico)
                <div class="border border-marun rounded-xl p-3">
                    <i data-lucide="{{ $ico }}" class="w-5 h-5 mb-1"></i>
                    <p class="text-base font-medium">{{ $kat }}</p>
                    <p class="text-sm font-bold">{{ $kategoriCounts[$kat] ?? 0 }}</p>
                    <p class="text-[11px] opacity-75">Pengaduan</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection