@extends('layouts.app')
@section('title', 'Data Transaksi')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Data Transaksi', 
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
    <form method="GET" action="{{ route('admin.transaksi') }}" class="flex flex-col sm:flex-row gap-3 justify-between">
        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Cari penyewa, kamar, atau bulan..."
            class="border border-marun rounded-full px-5 py-2.5 text-sm bg-transparent text-marun w-full sm:w-80 focus:outline-none">

        <div class="flex gap-2">
            <select name="status" onchange="this.form.submit()"
                class="border border-marun rounded-full px-5 py-2.5 text-sm bg-krem text-marun focus:outline-none cursor-pointer">
                @foreach(['Semua Status', 'Lunas', 'Belum Lunas'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-marun text-krem px-6 py-2.5 rounded-full text-sm hover:opacity-90 cursor-pointer">
                Cari
            </button>
        </div>
    </form>

    <!-- Tabel Data Transaksi -->
    <div class="border border-marun rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="border-b border-marun bg-marun/[0.04] text-marun">
                        <th class="py-3 px-3 border-r border-marun text-center font-medium w-12">No</th>
                        <th class="py-3 px-4 border-r border-marun text-left font-medium">Nama Penyewa</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Kamar</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Bulan Tagihan</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Nominal</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Metode</th>
                        <th class="py-3 px-4 text-center font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-marun">
                    @forelse($transaksis as $i => $t)
                    <tr class="hover:bg-marun/[0.02] transition">
                        <td class="py-3.5 px-3 border-r border-marun text-center">{{ $i + 1 }}</td>
                        <td class="py-3.5 px-4 border-r border-marun font-medium">{{ $t->nama_penyewa }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center whitespace-nowrap">{{ $t->nomor_kamar }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center whitespace-nowrap">{{ $t->bulan_tagihan }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center whitespace-nowrap font-medium">Rp {{ number_format($t->jumlah, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center whitespace-nowrap">{{ $t->metode_pembayaran ?? 'Transfer Bank' }}</td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            @php
                                $bg = ($t->status_pembayaran === 'Lunas')
                                    ? 'bg-[#8DF58C] text-marun'
                                    : 'bg-[#E52B2B] text-white';
                            @endphp
                            <span class="px-3.5 py-1 rounded-full text-xs font-medium inline-block {{ $bg }}">
                                {{ $t->status_pembayaran ?? 'Belum Lunas' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-marun/70">Belum ada data transaksi.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection