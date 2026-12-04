@extends('layouts.app')
@section('title', 'Verifikasi Booking')

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Verifikasi Booking',
'menus' => [
['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')],
['label' => 'Data Pengguna', 'url' => route('admin.pengguna')],
['label' => 'Data Pengaduan', 'url' => route('admin.pengaduan')],
['label' => 'Data Transaksi', 'url' => route('admin.transaksi')],
['label' => 'Verifikasi Booking', 'url' => route('admin.booking')],
['label' => 'Keluar / Logout', 'url' => route('logout')],
]
])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4">
    @if(session('success'))
    <div class="mb-4 p-4 rounded-xl bg-green-200 border border-green-500 text-green-900 font-sans text-sm">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error_msg'))
    <div class="mb-4 p-4 rounded-xl bg-red-200 border border-red-500 text-red-900 font-sans text-sm">
        {{ session('error_msg') }}
    </div>
    @endif

    <!-- Tabel Verifikasi Booking (Persis Figma) -->
    <div class="overflow-x-auto border border-marun">
        <table class="w-full text-center border-collapse text-lg">
            <thead>
                <tr class="border-b border-marun bg-marun/5">
                    <th class="py-3 px-4 border-r border-marun">No</th>
                    <th class="py-3 px-4 border-r border-marun">Nama</th>
                    <th class="py-3 px-4 border-r border-marun">Nomor Tlp</th>
                    <th class="py-3 px-4 border-r border-marun">Email</th>
                    <th class="py-3 px-4 border-r border-marun">Kategori</th>
                    <th class="py-3 px-4 border-r border-marun">Status</th>
                    <th class="py-3 px-4">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-marun">
                @forelse($bookings as $index => $b)
                <tr>
                    <td class="py-3 px-4 border-r border-marun">{{ $index + 1 }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $b->nama }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $b->no_hp }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $b->email }}</td>
                    <td class="py-3 px-4 border-r border-marun">{{ $b->kategori_kamar }}</td>
                    <td class="py-3 px-4 border-r border-marun">
                        @php
                        $badge = match($b->status) {
                        'Berhasil' => 'bg-[#8DF58C] text-marun',
                        'Gagal' => 'bg-[#E52B2B] text-marun',
                        default => 'bg-[#EFE365] text-marun',
                        };
                        @endphp
                        <span class="px-5 py-1 rounded-full text-base font-medium {{ $badge }}">
                            {{ $b->status }}
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex items-center justify-center gap-2">
                            <!-- Tombol ACC -->
                            <form action="{{ route('admin.booking.approve', $b->id) }}" method="POST">
                                @csrf
                                <button type="submit" title="ACC Booking & Beri Kode Unik"
                                    class="px-3 py-1 rounded-lg bg-green-600 text-white text-xs font-sans font-semibold hover:bg-green-700 transition">
                                    ACC
                                </button>
                            </form>

                            <!-- Tombol Tolak -->
                            <form action="{{ route('admin.booking.reject', $b->id) }}" method="POST">
                                @csrf
                                <button type="submit" title="Tolak Booking"
                                    class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-sans font-semibold hover:bg-red-700 transition">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-6 opacity-70">Belum ada pengajuan booking masuk.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection