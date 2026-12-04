@extends('layouts.app')
@section('title', 'Dashboard Penyewa')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Selamat datang Penyewa',
        'menus' => [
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

    {{-- Banner Pemberitahuan Di-ACC Admin & Kode Unik ID Penyewa --}}
    @if(isset($user) && $user->kode_penyewa)
        <div class="mb-6 p-6 rounded-2xl bg-marun text-krem shadow-lg border-2 border-marun flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-full bg-krem text-marun flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="check-circle-2" class="w-7 h-7"></i>
                </div>
                <div>
                    <p class="text-2xl font-semibold">Selamat! Pengajuan Sewa Kamar Anda Telah Di-ACC Admin</p>
                    <p class="text-base opacity-90 mt-1">
                        Halo <strong>{{ $user->name }}</strong> ({{ $user->nomor_kamar ?? 'Kamar 1' }}), akun Anda sudah aktif sebagai Penyewa. Gunakan <strong>Kode Unik ID Penyewa</strong> di samping untuk login ke menu <strong>Form Pengaduan</strong> jika ada kerusakan fasilitas.
                    </p>
                </div>
            </div>
            <div class="bg-krem text-marun px-6 py-3 rounded-xl text-center shrink-0 border border-marun">
                <span class="block text-xs uppercase tracking-widest font-sans font-semibold">Kode Unik ID Penyewa</span>
                <span class="font-sans font-extrabold text-3xl tracking-wider select-all">{{ $user->kode_penyewa }}</span>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Kolom Kiri (7 Kolom): 3 Kartu Ringkasan, Pengaduan Terbaru & Tagihan Sewa -->
        <div class="lg:col-span-7 space-y-6">
            <!-- 3 Kartu Atas: Nomor Kamar, Pengaduan, Tagihan Sewa -->
            <div class="grid grid-cols-3 gap-4 max-w-md">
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
                    <table class="w-full text-center text-xs border-collapse">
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
                            @forelse($pengaduanSaya->take(3) as $i => $p)
                            <tr>
                                <td class="py-2 px-2 border-r border-marun">{{ $i + 1 }}</td>
                                <td class="py-2 px-2 border-r border-marun">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y') }}</td>
                                <td class="py-2 px-2 border-r border-marun">{{ $user->name ?? 'Penyewa' }}</td>
                                <td class="py-2 px-2 border-r border-marun">{{ $p->deskripsi }}</td>
                                <td class="py-2 px-2 border-r border-marun">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#EFE365]">{{ $p->prioritas }}</span>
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
                            <div class="w-12 h-12 rounded-full border border-marun flex items-center justify-center">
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
                @foreach($pengumumans as $info)
                <div class="p-5 flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full border border-marun flex items-center justify-center shrink-0">
                        <i data-lucide="{{ $info->ikon === 'calendar' ? 'calendar' : 'megaphone' }}" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h4 class="font-sans font-bold text-base">{{ $info->judul }}</h4>
                        <p class="text-sm opacity-90 mt-0.5">{{ $info->isi }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection