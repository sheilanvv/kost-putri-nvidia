@extends('layouts.app')
@section('title', 'Dashboard Penyewa')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Selamat datang ' . ($user->name ?? session('user_name', 'Penyewa')),
        'homeUrl' => route('penyewa.dashboard'),
        'menus' => $sudahPenyewa
            ? [
                ['label' => 'Form Pengaduan', 'url' => route('pengaduan.cek')],
                ['label' => 'Riwayat Pengaduan', 'url' => route('pengaduan.cek', ['tab' => 'update'])],
                ['label' => 'Tagihan Pembayaran', 'url' => route('penyewa.tagihan')],
                ['label' => 'Pesan & Pengumuman', 'url' => route('penyewa.pesan_pengumuman')],
                ['label' => 'Keluar / Logout', 'url' => route('logout')],
            ]
            : [
                ['label' => 'Sewa Kost / Booking', 'url' => route('sewa')],
                ['label' => 'Kembali ke Beranda', 'url' => route('home')],
                ['label' => 'Keluar / Logout', 'url' => route('logout')],
            ]
    ])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4">
    @if(!$sudahPenyewa)
        <!-- TAMPILAN JIKA BELUM BOOKING / MENUNGGU ACC ADMIN -->
        <div class="max-w-2xl mx-auto my-8 sm:my-14 border-2 border-marun rounded-3xl p-6 sm:p-10 text-center shadow-sm">
            @if(isset($bookingTerakhir) && $bookingTerakhir->status === 'Menunggu')
                <div class="w-16 h-16 rounded-full bg-[#EFE365] border border-marun flex items-center justify-center mx-auto mb-5">
                    <i data-lucide="clock" class="w-8 h-8 text-marun"></i>
                </div>
                <h2 class="text-2xl sm:text-3xl font-semibold">
                    Selamat datang {{ $user->name ?? session('user_name') }}
                </h2>
                <p class="text-base sm:text-lg opacity-85 mt-3 mb-7 leading-relaxed">
                    Pengajuan booking kamar kategori <strong>{{ $bookingTerakhir->kategori_kamar }}</strong> Anda sedang menunggu verifikasi Admin. Layanan penyewa akan terbuka otomatis setelah di-ACC.
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('sewa') }}" class="bg-marun text-krem px-7 py-2.5 rounded-full text-base sm:text-lg hover:opacity-90 transition">
                        Cek Status Booking
                    </a>
                    <a href="{{ route('home') }}" class="border border-marun px-7 py-2.5 rounded-full text-base sm:text-lg hover:bg-marun/5 transition">
                        Ke Beranda
                    </a>
                </div>
            @else
                <div class="w-16 h-16 rounded-full border-2 border-marun flex items-center justify-center mx-auto mb-5">
                    <i data-lucide="lock" class="w-8 h-8 text-marun"></i>
                </div>
                <h2 class="text-2xl sm:text-3xl font-semibold">
                    Selamat datang {{ $user->name ?? session('user_name') }}
                </h2>
                <p class="text-base sm:text-lg opacity-85 mt-3 mb-7 leading-relaxed">
                    Lakukan pembookingan dahulu untuk melanjutkan layanan
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('sewa') }}" class="bg-marun text-krem px-7 py-2.5 rounded-full text-base sm:text-lg hover:opacity-90 transition inline-flex items-center gap-2">
                        <span>Lakukan Pembookingan</span>
                        <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </a>
                    <a href="{{ route('home') }}" class="border border-marun px-7 py-2.5 rounded-full text-base sm:text-lg hover:bg-marun/5 transition">
                        Ke Beranda
                    </a>
                </div>
            @endif
        </div>
    @else
        <!-- TAMPILAN DASHBOARD PENYEWA AKTIF -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Kolom Kiri (7 Kolom): 3 Kartu Ringkasan, Pengaduan Terbaru & Tagihan Sewa -->
            <div class="lg:col-span-7 space-y-6">
                <!-- 3 Kartu Atas: Nomor Kamar, Pengaduan, Tagihan Sewa -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-md">
                    <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between">
                        <p class="text-xs opacity-80">Nomor Kamar</p>
                        <p class="text-3xl font-semibold">{{ preg_replace('/[^0-9]/', '', $user->nomor_kamar ?? '1') ?: '1' }}</p>
                    </div>
                    <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between">
                        <p class="text-xs opacity-80">Pengaduan</p>
                        <p class="text-3xl font-semibold">{{ $pengaduanSaya->count() }}</p>
                    </div>
                    <div class="border border-marun rounded-xl p-4 h-28 flex flex-col justify-between">
                        <p class="text-xs opacity-80">Tagihan Sewa</p>
                        <p class="text-3xl font-semibold">{{ $tagihanTerbaru ? 1 : 0 }}</p>
                    </div>
                </div>

                <!-- Pengaduan Terbaru Penyewa -->
                <div>
                    <div class="flex justify-end mb-1">
                        <a href="{{ route('pengaduan.cek', ['tab' => 'update']) }}" class="text-xs hover:underline">Lihat Riwayat &gt;</a>
                    </div>
                    <div class="border border-marun rounded-xl overflow-hidden">
                        <div class="px-4 py-2 border-b border-marun flex items-center gap-2 font-medium">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                            <span>Pengaduan Terbaru</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-center text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-marun">
                                        <th class="py-2 px-2 border-r border-marun">No</th>
                                        <th class="py-2 px-2 border-r border-marun">Tanggal</th>
                                        <th class="py-2 px-2 border-r border-marun">Pelapor</th>
                                        <th class="py-2 px-2 border-r border-marun">Kategori</th>
                                        <th class="py-2 px-2 border-r border-marun">Prioritas</th>
                                        <th class="py-2 px-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-marun">
                                    @forelse($pengaduanSaya->take(3) as $i => $p)
                                    <tr>
                                        <td class="py-2 px-2 border-r border-marun">{{ $i + 1 }}</td>
                                        <td class="py-2 px-2 border-r border-marun">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                                        <td class="py-2 px-2 border-r border-marun">{{ $user->name ?? 'Penyewa' }}</td>
                                        <td class="py-2 px-2 border-r border-marun">{{ $p->deskripsi }}</td>
                                        <td class="py-2 px-2 border-r border-marun">
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#EFE365]">{{ $p->prioritas ?? 'Sedang' }}</span>
                                        </td>
                                        <td class="py-2 px-2">
                                            @php
                                                $bg = match($p->status) {
                                                    'Selesai' => 'bg-[#8DF58C]',
                                                    'Belum diperbaiki' => 'bg-[#E52B2B]',
                                                    default => 'bg-[#EFE365]',
                                                };
                                            @endphp
                                            <span class="px-2.5 py-0.5 rounded-full {{ $bg }}">{{ $p->status }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="py-4 opacity-70">Belum ada riwayat pengaduan.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Kartu Tagihan Sewa -->
                <div>
                    <div class="flex justify-end mb-1">
                        <a href="{{ route('penyewa.tagihan') }}" class="text-xs hover:underline">Lihat Detail Pembayaran &gt;</a>
                    </div>
                    <div class="border border-marun rounded-xl overflow-hidden">
                        <div class="px-4 py-2 border-b border-marun flex items-center gap-2 font-medium">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                            <span>Tagihan Sewa</span>
                        </div>
                        <div class="p-4 flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-full border border-marun flex items-center justify-center shrink-0">
                                    <i data-lucide="calendar" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-base">Sewa Bulan {{ $tagihanTerbaru->bulan_tagihan ?? 'November 2026' }}</p>
                                    <p class="font-sans font-bold text-lg">Rp. {{ number_format($tagihanTerbaru->jumlah ?? 1300000, 2, '.', '.') }}</p>
                                </div>
                            </div>
                            <a href="{{ route('penyewa.tagihan') }}" class="bg-marun text-krem px-5 py-2 rounded-xl text-center text-xs hover:opacity-90 transition">
                                <p class="opacity-80">Jatuh Tempo</p>
                                <p class="font-semibold mt-0.5">
                                    {{ $tagihanTerbaru ? \Carbon\Carbon::parse($tagihanTerbaru->jatuh_tempo)->translatedFormat('d F Y') : '1 November 2026' }}
                                </p>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (5 Kolom): Kotak Pengumuman -->
            <div class="lg:col-span-5 border border-marun rounded-2xl overflow-hidden mt-6 lg:mt-16">
                <div class="bg-marun text-krem py-3 px-6 flex items-center justify-center gap-3 text-2xl">
                    <i data-lucide="megaphone" class="w-6 h-6"></i>
                    <span>Pengumuman</span>
                </div>
                <div class="divide-y divide-marun">
                    @forelse($pengumumans as $info)
                    <div class="p-5 flex items-center gap-4">
                        <div class="w-14 h-14 rounded-full border border-marun flex items-center justify-center shrink-0">
                            <i data-lucide="{{ ($info->ikon ?? '') === 'calendar' ? 'calendar' : 'megaphone' }}" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h4 class="font-sans font-bold text-base">{{ $info->judul }}</h4>
                            <p class="text-sm opacity-90 mt-0.5">{{ $info->isi }}</p>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center text-sm opacity-70">
                        Belum ada pengumuman terbaru.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection