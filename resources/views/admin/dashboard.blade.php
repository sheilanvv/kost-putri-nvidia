@extends('layouts.app')
@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Selamat datang ' . (session('admin_name') ?? session('user_name') ?? 'Admin'),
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
@php
    $fasilitasList = $fasilitasList ?? [];
    $jumlahFasilitasAktif = count(array_filter($fasilitasList, fn($f) => !empty($f['aktif'])));

    $stats = [
        ['icon' => 'users', 'value' => $totalPengguna, 'label' => 'Total pengguna'],
        ['icon' => 'building-2', 'value' => $jumlahFasilitasAktif > 0 ? $jumlahFasilitasAktif : 8, 'label' => 'Fasilitas kost'],
        ['icon' => 'tag', 'value' => $totalKerusakan, 'label' => 'Total kerusakan'],
        ['icon' => 'file-text', 'value' => $totalPengaduan, 'label' => 'Total pengaduan'],
        ['icon' => 'bed', 'value' => $kamarTersedia, 'label' => 'Kamar tersedia'],
        ['icon' => 'credit-card', 'value' => $totalTransaksi, 'label' => 'Total transaksi'],
    ];

    $kategoriList = [
        ['nama' => 'Listrik', 'ikon' => 'zap'],
        ['nama' => 'Air', 'ikon' => 'droplet'],
        ['nama' => 'AC', 'ikon' => 'snowflake'],
        ['nama' => 'Perabotan', 'ikon' => 'armchair'],
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 space-y-6">
    @if(session('success'))
    <div class="px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ $errors->first() }}
    </div>
    @endif

    <!-- Baris Pintasan Kelola Pengumuman & Pesan -->
    <div class="border border-marun rounded-2xl px-5 py-3.5 bg-marun/[0.03] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-marun">
            <i data-lucide="megaphone" class="w-5 h-5 shrink-0"></i>
            <div>
                <p class="text-sm font-semibold">Kelola Pesan &amp; Pengumuman Kost</p>
                <p class="text-xs text-marun/75">Buat, perbarui, dan kelola pengumuman umum atau pesan khusus penghuni.</p>
            </div>
        </div>
        <a href="{{ route('admin.pengumuman') }}"
           class="px-4 py-2 rounded-xl bg-marun text-krem text-xs sm:text-sm font-medium hover:opacity-90 transition">
            Kelola Pengumuman &amp; Pesan
        </a>
    </div>

    <!-- Baris Pintasan Kelola Data Kost (Redirect ke Halaman Terpisah) -->
    <div class="border border-marun rounded-2xl px-5 py-3.5 bg-marun/[0.03] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-marun">
            <i data-lucide="sliders-horizontal" class="w-5 h-5 shrink-0"></i>
            <div>
                <p class="text-sm font-semibold">Kelola Data Kost</p>
                <p class="text-xs text-marun/75">Atur informasi &amp; ketersediaan kamar, fasilitas kost, serta kategori kerusakan.</p>
            </div>
        </div>
        <a href="{{ route('admin.kelola_kost') }}"
           class="px-4 py-2 rounded-xl bg-marun text-krem text-xs sm:text-sm font-medium hover:opacity-90 transition">
            Kelola Data Kost
        </a>
    </div>

    <!-- 6 Kartu Statistik Utama -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        @foreach($stats as $st)
        <div class="border border-marun rounded-2xl p-4 flex flex-col justify-between h-28 bg-marun/[0.02]">
            <div class="flex items-center justify-between text-marun/80">
                <i data-lucide="{{ $st['icon'] }}" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-semibold text-marun">{{ $st['value'] }}</p>
                <p class="text-xs text-marun/75 mt-0.5">{{ $st['label'] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Tabel Pengaduan Terbaru & Kategori Kerusakan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Pengaduan Terbaru (8 Kolom) -->
        <div class="lg:col-span-8 border border-marun rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-marun bg-marun/[0.04] flex items-center justify-between">
                <div class="flex items-center gap-2 font-medium text-base text-marun">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    <span>Pengaduan Terbaru</span>
                </div>
                <a href="{{ route('admin.pengaduan') }}" class="text-xs text-marun hover:underline">Lihat Semua &gt;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-center text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-marun bg-marun/[0.02]">
                            <th class="py-2.5 px-2 border-r border-marun">No</th>
                            <th class="py-2.5 px-2 border-r border-marun">Tanggal</th>
                            <th class="py-2.5 px-2 border-r border-marun">Pelapor</th>
                            <th class="py-2.5 px-2 border-r border-marun">Kategori</th>
                            <th class="py-2.5 px-2 border-r border-marun">Lokasi</th>
                            <th class="py-2.5 px-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-marun">
                        @forelse($pengaduanTerbaru as $i => $p)
                        <tr>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $i + 1 }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d M Y') }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->pelapor ?? $p->user->name ?? '-' }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->kategori }}</td>
                            <td class="py-2.5 px-2 border-r border-marun">{{ $p->lokasi }}</td>
                            <td class="py-2.5 px-2">
                                @php
                                    $bg = match($p->status) {
                                        'Selesai' => 'bg-[#8DF58C]',
                                        'Belum diperbaiki' => 'bg-[#E52B2B] text-white',
                                        default => 'bg-[#EFE365]',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full {{ $bg }}">{{ $p->status }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-6 text-marun/70">Belum ada data pengaduan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ringkasan Kategori Kerusakan (4 Kolom) -->
        <div class="lg:col-span-4 border border-marun rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-marun bg-marun/[0.04] flex items-center gap-2 font-medium text-base text-marun">
                <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                <span>Kategori Pengaduan</span>
            </div>
            <div class="divide-y divide-marun">
                @foreach($kategoriList as $kat)
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full border border-marun flex items-center justify-center text-marun">
                            <i data-lucide="{{ $kat['ikon'] }}" class="w-4 h-4"></i>
                        </div>
                        <span class="font-medium text-sm text-marun">{{ $kat['nama'] }}</span>
                    </div>
                    <span class="font-semibold text-base text-marun">{{ $kategoriCounts[$kat['nama']] ?? 0 }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection