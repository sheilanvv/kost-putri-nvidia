@extends('layouts.app')
@section('title', 'Tagihan Pembayaran')

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Tagihan Pembayaran',
'menus' => [
['label' => 'Dashboard Penyewa', 'url' => route('penyewa.dashboard')],
['label' => 'Form Pengaduan', 'url' => route('pengaduan.cek')],
['label' => 'Riwayat Pengaduan', 'url' => route('pengaduan.cek', ['tab' => 'update'])],
['label' => 'Tagihan Pembayaran', 'url' => route('penyewa.tagihan')],
['label' => 'Pesan dan pengumuman', 'url' => route('penyewa.dashboard')],
['label' => 'Keluar / Logout', 'url' => route('logout')],
]
])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4">
    <!-- KARTU TAGIHAN UTAMA (Persis Figma Gambar 3) -->
    <div class="border border-marun rounded-2xl overflow-hidden shadow-sm">
        <!-- Bagian Atas Marun -->
        <div class="bg-marun text-krem p-6 md:p-8 flex flex-wrap items-center justify-between gap-6">
            <div class="flex items-center gap-6">
                <i data-lucide="wallet" class="w-14 h-14 text-black/80 stroke-[2]"></i>
                <div>
                    <p class="text-2xl md:text-3xl font-normal">
                        Tagihan Sewa Bulan {{ $tagihanAktif->bulan_tagihan ?? 'November 2026' }}
                    </p>
                    <p class="font-sans font-bold text-3xl md:text-4xl mt-1">
                        Rp. {{ number_format($tagihanAktif->jumlah ?? 1300000, 2, '.', '.') }}
                    </p>
                </div>
            </div>

            <!-- Kotak Jatuh Tempo -->
            <div class="bg-krem text-marun px-7 py-3.5 rounded-2xl text-center">
                <span class="block text-sm opacity-80">Jatuh Tempo</span>
                <span class="block text-lg font-semibold mt-0.5">
                    {{ $tagihanAktif ? \Carbon\Carbon::parse($tagihanAktif->jatuh_tempo)->translatedFormat('d F Y') : '1 November 2026' }}
                </span>
            </div>
        </div>

        <!-- Bagian Rincian Tagihan -->
        <div class="px-6 py-4 border-b border-marun flex justify-between items-center text-lg">
            <div>
                <p class="font-medium">Rincian Tagihan</p>
                <p class="opacity-90 mt-0.5">Sewa Kamar</p>
            </div>
            <div class="text-right">
                <p class="opacity-0">.</p>
                <p class="font-medium">: &nbsp;&nbsp;&nbsp; Rp. {{ number_format($tagihanAktif->jumlah ?? 1300000, 2, ',', '.') }}</p>
            </div>
        </div>

        <!-- Bagian Total -->
        <div class="px-6 py-4 flex justify-between items-center text-lg font-medium">
            <p>Total</p>
            <p>: &nbsp;&nbsp;&nbsp; Rp. {{ number_format($tagihanAktif->jumlah ?? 1300000, 2, ',', '.') }}</p>
        </div>
    </div>

    <!-- BAGIAN BAWAH: RIWAYAT PEMBAYARAN (Persis Figma Gambar 3) -->
    <div class="mt-8">
        <h3 class="text-xl mb-3">Riwayat Pembayaran</h3>

        <div class="border border-marun rounded-2xl overflow-hidden">
            <table class="w-full text-center border-collapse text-lg">
                <thead>
                    <tr>
                        <th class="py-3 px-4 border-r border-marun font-normal">Tanggal</th>
                        <th class="py-3 px-4 border-r border-marun font-normal">Metode Pembayaran</th>
                        <th class="py-3 px-4 border-r border-marun font-normal">Jumlah</th>
                        <th class="py-3 px-4 font-normal">Status Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatTagihan as $item)
                    <tr>
                        <td class="py-4 px-4 border-r border-marun">
                            {{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('j F Y') }}
                        </td>
                        <td class="py-4 px-4 border-r border-marun">
                            {{ $item->metode_pembayaran ?? 'Transfer Bank' }}
                        </td>
                        <td class="py-4 px-4 border-r border-marun">
                            Rp. {{ number_format($item->jumlah, 2, ',', '.') }}
                        </td>
                        <td class="py-4 px-4 font-medium">
                            {{ $item->status_pembayaran }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td class="py-4 px-4 border-r border-marun">1 November 2026</td>
                        <td class="py-4 px-4 border-r border-marun">Transfer Bank</td>
                        <td class="py-4 px-4 border-r border-marun">Rp. 1.300.000,00</td>
                        <td class="py-4 px-4 font-medium">Lunas</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection