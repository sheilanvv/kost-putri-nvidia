@extends('layouts.app')
@section('title', 'Verifikasi Booking')

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Verifikasi Booking',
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
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 text-marun">
    @if(session('success'))
    <div class="mb-4 p-3.5 rounded-xl bg-green-200 border border-green-600 text-green-900 font-sans text-sm">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error_msg') || session('error'))
    <div class="mb-4 p-3.5 rounded-xl bg-red-200 border border-red-600 text-red-900 font-sans text-sm">
        {{ session('error_msg') ?? session('error') }}
    </div>
    @endif

    <!-- Baris Pencarian & Filter Semua Status (Responsif) -->
    <form method="GET" action="{{ route('admin.booking') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 mb-6">
        <div class="relative flex-1 max-w-md">
            <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 opacity-60"></i>
            <input type="text" name="search" value="{{ request('search') }}"
                placeholder="Cari nama, nomor telepon, atau email..."
                class="w-full border border-marun bg-transparent rounded-xl pl-10 pr-4 py-2 text-sm focus:outline-none">
        </div>

        <div class="flex items-center gap-3">
            <select name="status" onchange="this.form.submit()"
                class="border border-marun bg-krem rounded-xl px-4 py-2 text-sm focus:outline-none cursor-pointer">
                <option value="Semua Status" {{ request('status') === 'Semua Status' ? 'selected' : '' }}>Semua Status</option>
                <option value="Berhasil" {{ request('status') === 'Berhasil' ? 'selected' : '' }}>Diterima / Berhasil</option>
                <option value="Menunggu" {{ request('status') === 'Menunggu' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="Ditolak" {{ in_array(request('status'), ['Ditolak', 'Gagal'], true) ? 'selected' : '' }}>Ditolak</option>
            </select>

            @if(request('search') || (request('status') && request('status') !== 'Semua Status'))
            <a href="{{ route('admin.booking') }}" class="text-xs underline opacity-75 hover:opacity-100">Reset</a>
            @endif
        </div>
    </form>

    <!-- Tabel Verifikasi Booking (Responsif & Dropdown Tidak Terpotong) -->
    <div class="overflow-x-auto pb-28">
        <div class="border border-marun rounded-2xl bg-krem min-w-[720px] overflow-hidden">
            <table class="w-full text-center text-marun border-collapse text-sm">
                <thead>
                    <tr class="border-b border-marun bg-marun/[0.04]">
                        <th class="py-3 px-3 md:px-4 border-r border-marun font-semibold w-12">No</th>
                        <th class="py-3 px-3 md:px-4 border-r border-marun font-semibold">Nama</th>
                        <th class="py-3 px-3 md:px-4 border-r border-marun font-semibold">Nomor Tlp</th>
                        <th class="py-3 px-3 md:px-4 border-r border-marun font-semibold">Email</th>
                        <th class="py-3 px-3 md:px-4 border-r border-marun font-semibold">Status</th>
                        <th class="py-3 px-3 md:px-4 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $i => $b)
                    @php
                    $namaTampil = $b->nama ?? $b->nama_lengkap ?? $b->name ?? '-';
                    $namaEscaped = addslashes((string) $namaTampil);
                    @endphp
                    <tr class="border-b border-marun last:border-b-0 hover:bg-marun/[0.02] transition">
                        <td class="py-3.5 px-3 md:px-4 border-r border-marun">{{ $i + 1 }}</td>
                        <td class="py-3.5 px-3 md:px-4 border-r border-marun font-medium">
                            {{ $namaTampil }}
                            @if(!empty($b->nomor_kamar))
                            <span class="block text-xs opacity-70">{{ $b->nomor_kamar }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 md:px-4 border-r border-marun whitespace-nowrap">{{ $b->no_hp ?? $b->no_telepon ?? $b->no_tlp ?? '-' }}</td>
                        <td class="py-3.5 px-3 md:px-4 border-r border-marun break-all">{{ $b->email ?? '-' }}</td>
                        <td class="py-3.5 px-3 md:px-4 border-r border-marun whitespace-nowrap">
                            @php
                            $statusText = trim((string) ($b->status_booking ?? $b->status ?? 'Menunggu'));
                            $statusLower = strtolower($statusText);

                            $badge = match(true) {
                            in_array($statusLower, ['berhasil', 'diterima', 'disetujui', 'approved'], true) => 'bg-[#8DF58C] text-marun',
                            in_array($statusLower, ['ditolak', 'rejected', 'gagal', 'batal', 'cancelled'], true) => 'bg-[#E52B2B] text-white',
                            default => 'bg-[#EFE365] text-marun',
                            };

                            $labelStatus = match(true) {
                            in_array($statusLower, ['berhasil', 'diterima', 'disetujui', 'approved'], true) => 'Diterima',
                            in_array($statusLower, ['ditolak', 'rejected', 'gagal', 'batal', 'cancelled'], true) => 'Ditolak',
                            default => 'Menunggu Verifikasi',
                            };
                            @endphp
                            <span class="px-4 py-1 rounded-full text-xs font-medium inline-block min-w-[130px] {{ $badge }}">
                                {{ $labelStatus }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 md:px-4 whitespace-nowrap">
                            <div class="flex items-center justify-center gap-2.5">
                                <!-- Tombol Ikon Tulisan dengan Dropdown Diterima / Ditolak -->
                                <div class="relative inline-block" x-data="{ openAksi: false }">
                                    <button type="button" @click="openAksi = !openAksi" title="Pilih Verifikasi (Diterima / Ditolak)"
                                        class="p-1.5 rounded-lg border border-marun hover:bg-marun hover:text-krem transition cursor-pointer inline-flex items-center gap-1">
                                        <i data-lucide="square-pen" class="w-4 h-4"></i>
                                        <i data-lucide="chevron-down" class="w-3 h-3"></i>
                                    </button>

                                    <div x-show="openAksi" @click.away="openAksi = false"
                                        class="absolute right-0 mt-1.5 w-44 bg-krem border border-marun rounded-xl shadow-lg z-40 overflow-hidden text-left text-xs"
                                        style="display: none;">
                                        <!-- Pilihan 1: Diterima (ACC -> Aktif jadi Penyewa & Kirim Tagihan Midtrans) -->
                                        <form action="{{ route('admin.booking.approve', $b->id) }}" method="POST"
                                            onsubmit="return confirm('Terima / ACC pengajuan sewa atas nama {{ $namaEscaped }}?')">
                                            @csrf
                                            <button type="submit"
                                                class="w-full px-3.5 py-2.5 hover:bg-[#8DF58C]/40 flex items-center gap-2 cursor-pointer font-medium">
                                                <span class="w-2.5 h-2.5 rounded-full bg-[#8DF58C] border border-black/30"></span>
                                                <span>Diterima (ACC)</span>
                                            </button>
                                        </form>

                                        <!-- Pilihan 2: Ditolak -->
                                        <form action="{{ route('admin.booking.reject', $b->id) }}" method="POST"
                                            onsubmit="return confirm('Tolak pengajuan sewa atas nama {{ $namaEscaped }}?')">
                                            @csrf
                                            <button type="submit"
                                                class="w-full px-3.5 py-2.5 hover:bg-[#E52B2B]/20 flex items-center gap-2 border-t border-marun/20 cursor-pointer font-medium text-red-800">
                                                <span class="w-2.5 h-2.5 rounded-full bg-[#E52B2B] border border-black/30"></span>
                                                <span>Ditolak</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Tombol Ikon Sampah (Hapus Data / Riwayat Booking) -->
                                <form action="{{ route('admin.booking.destroy', $b->id) }}" method="POST"
                                    onsubmit="return confirm('Hapus riwayat booking atas nama {{ $namaEscaped }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus Riwayat Booking"
                                        class="p-1.5 rounded-lg border border-marun hover:bg-red-200 text-red-700 transition cursor-pointer">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 opacity-70">Data booking tidak ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection