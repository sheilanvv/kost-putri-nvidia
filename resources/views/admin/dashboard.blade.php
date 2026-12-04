@extends('layouts.app')
@section('title', 'Dashboard Admin')

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Selamat datang Admin',
'menus' => [
['label' => 'Data Pengguna', 'url' => route('admin.pengguna')],
['label' => 'Data Pengaduan', 'url' => route('admin.pengaduan')],
['label' => 'Data Transaksi', 'url' => route('admin.transaksi')],
['label' => 'Verifikasi Booking', 'url' => route('admin.booking')],
['label' => 'Keluar / Logout', 'url' => route('logout')],
]
])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4 space-y-6">
    <!-- 6 Kartu Statistik -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        @php
        $stats = [
        ['icon' => 'users', 'value' => $totalPengguna, 'label' => 'Total pengguna'],
        ['icon' => 'building-2', 'value' => 8, 'label' => 'Fasilitas kost'],
        ['icon' => 'tag', 'value' => $totalKerusakan, 'label' => 'Total kerusakan'],
        ['icon' => 'file-text', 'value' => $totalPengaduan, 'label' => 'Total pengaduan'],
        ['icon' => 'bed', 'value' => 11, 'label' => 'Kamar tersedia'],
        ['icon' => 'credit-card', 'value' => $totalTransaksi, 'label' => 'Total transaksi'],
        ];
        @endphp

        @foreach($stats as $stat)
        <div class="border border-marun rounded-xl p-4 flex flex-col justify-between h-32">
            <i data-lucide="{{ $stat['icon'] }}" class="w-7 h-7 text-marun"></i>
            <div>
                <p class="text-3xl font-semibold leading-none">{{ $stat['value'] }}</p>
                <p class="text-xs mt-1 opacity-80">{{ $stat['label'] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Bawah: Tabel Pengaduan Terbaru + Pengaduan Berdasarkan Kategori -->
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
                            <th class="py-2 px-2 border-r border-marun">Deskripsi kerusakan</th>
                            <th class="py-2 px-2 border-r border-marun">Lokasi kerusakan</th>
                            <th class="py-2 px-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-marun">
                        @foreach($pengaduanTerbaru as $i => $p)
                        <tr>
                            <td class="py-2 px-2 border-r border-marun">{{ $i + 1 }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ $p->user->name ?? '-' }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ $p->deskripsi }}</td>
                            <td class="py-2 px-2 border-r border-marun">{{ $p->lokasi }}</td>
                            <td class="py-2 px-2">
                                @php
                                $bg = match($p->status) {
                                'Selesai' => 'bg-[#8DF58C]',
                                'Belum diperbaiki' => 'bg-[#E52B2B]',
                                default => 'bg-[#EFE365]',
                                };
                                @endphp
                                <span class="px-3 py-0.5 rounded-full text-xs {{ $bg }}">{{ $p->status }}</span>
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