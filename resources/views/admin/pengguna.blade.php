@extends('layouts.app')
@section('title', 'Data Pengguna')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Data Pengguna', // sesuaikan judul halaman masing-masing
        'homeUrl' => route('admin.dashboard'),
        'menus' => [
            ['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')],
            ['label' => 'Data Pengguna', 'url' => route('admin.pengguna')],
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

    <!-- Notifikasi Sukses / Error -->
    @if(session('success'))
    <div class="px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm flex items-center justify-between">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ session('error') }}
    </div>
    @endif

    <!-- Filter & Pencarian -->
    <form method="GET" action="{{ route('admin.pengguna') }}" class="flex flex-col sm:flex-row gap-3 justify-between">
        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Cari nama, email, atau nomor kamar..."
            class="border border-marun rounded-full px-5 py-2.5 text-sm bg-transparent text-marun w-full sm:w-80 focus:outline-none">

        <div class="flex gap-2">
            <select name="role" onchange="this.form.submit()"
                class="border border-marun rounded-full px-5 py-2.5 text-sm bg-krem text-marun focus:outline-none cursor-pointer">
                @foreach(['Semua Role', 'Admin', 'Petugas', 'Penyewa', 'Calon Penyewa'] as $r)
                    <option value="{{ $r }}" {{ request('role') === $r ? 'selected' : '' }}>{{ $r }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-marun text-krem px-6 py-2.5 rounded-full text-sm hover:opacity-90 cursor-pointer">
                Cari
            </button>
        </div>
    </form>

    <!-- Tabel Data Pengguna -->
    <div class="border border-marun rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="border-b border-marun bg-marun/[0.04] text-marun">
                        <th class="py-3 px-3 border-r border-marun text-center font-medium w-12">No</th>
                        <th class="py-3 px-4 border-r border-marun text-left font-medium">Nama Lengkap</th>
                        <th class="py-3 px-4 border-r border-marun text-left font-medium">Email</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">No. HP</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Nomor Kamar</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Role</th>
                        <th class="py-3 px-4 text-center font-medium w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-marun">
                    @forelse($penggunas as $i => $u)
                    <tr class="hover:bg-marun/[0.02] transition">
                        <td class="py-3.5 px-3 border-r border-marun text-center">{{ $i + 1 }}</td>
                        <td class="py-3.5 px-4 border-r border-marun font-medium">{{ $u->name }}</td>
                        <td class="py-3.5 px-4 border-r border-marun">{{ $u->email }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">{{ $u->no_hp ?? '-' }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">{{ $u->nomor_kamar ?? '-' }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">
                            @php
                                $badge = match($u->role) {
                                    'Admin' => 'bg-marun text-krem',
                                    'Petugas' => 'bg-[#EFE365] text-marun',
                                    'Penyewa' => 'bg-[#8DF58C] text-marun',
                                    default => 'border border-marun text-marun',
                                };
                            @endphp
                            <span class="px-3.5 py-1 rounded-full text-xs font-medium inline-block {{ $badge }}">{{ $u->role }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if(strtolower($u->role ?? '') !== 'admin')
                            <form action="{{ route('admin.pengguna.destroy', $u->id) }}" method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus {{ $u->name }} beserta seluruh data booking dan tagihannya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="bg-red-700 hover:bg-red-800 text-white text-xs font-medium px-4 py-1.5 rounded-full transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                            @else
                            <span class="text-xs text-marun/40">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-marun/70">Data pengguna tidak ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection