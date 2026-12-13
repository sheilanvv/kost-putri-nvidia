@extends('layouts.app')
@section('title', 'Pengumuman & Pesan')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Pengumuman & Pesan',
        'homeUrl' => route('admin.dashboard'),
        'menus' => [
            ['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')],
            ['label' => 'Kelola Kost', 'url' => route('admin.kelola_kost')],
            ['label' => 'Kelola Pengguna', 'url' => route('admin.pengguna')],
            ['label' => 'Kelola Booking', 'url' => route('admin.booking')],
            ['label' => 'Data Pengaduan', 'url' => route('admin.pengaduan')],
            ['label' => 'Data Transaksi', 'url' => route('admin.transaksi')],
            ['label' => 'Pengumuman & Pesan', 'url' => route('admin.pengumuman')],
            ['label' => 'Keluar / Logout', 'url' => route('admin.logout')],
        ]
    ])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4 space-y-6">
    @if(session('success'))
    <div class="p-4 rounded-xl bg-[#8DF58C]/60 border border-marun text-marun text-sm font-medium">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-xl bg-red-100 border border-red-400 text-red-800 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kiri (5 Kolom): Form Buat Pengumuman untuk Semua Penghuni -->
        <div class="lg:col-span-5 border-2 border-marun rounded-2xl overflow-hidden bg-krem">
            <div class="px-5 py-3.5 bg-marun text-krem flex items-center gap-2 font-medium text-base">
                <i data-lucide="megaphone" class="w-4 h-4"></i>
                <span>Buat Pengumuman & Pesan</span>
            </div>

            <form action="{{ route('admin.pengumuman.store') }}" method="POST" class="p-5 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-marun mb-1.5">Jenis Informasi</label>
                    <select name="kategori" class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2.5 text-sm text-marun focus:outline-none">
                        <option value="Info Umum">Info Umum</option>
                        <option value="Jadwal Pemeliharaan">Jadwal Pemeliharaan</option>
                        <option value="Peraturan Kost">Peraturan Kost</option>
                        <option value="Info Tagihan">Info Tagihan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-marun mb-1.5">Judul Pesan</label>
                    <input type="text" name="judul" required value="{{ old('judul') }}"
                        placeholder="Contoh: Jadwal Pemeliharaan Fasilitas Kost"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2.5 text-sm text-marun focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-marun mb-1.5">Isi Pesan / Pengumuman</label>
                    <textarea name="isi" rows="5" required
                        placeholder="Tuliskan detail pesan atau pengumuman untuk semua penghuni..."
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2.5 text-sm text-marun focus:outline-none">{{ old('isi') }}</textarea>
                </div>

                <button type="submit" class="w-full bg-marun text-krem py-2.5 rounded-xl text-sm font-medium hover:opacity-90 transition cursor-pointer">
                    Publikasikan ke Semua Penghuni
                </button>
            </form>
        </div>

        <!-- Kanan (7 Kolom): Riwayat Pengumuman -->
        <div class="lg:col-span-7 space-y-4">
            <h2 class="text-xl font-medium text-marun">Riwayat Pengumuman & Pesan</h2>

            @forelse($pengumumans as $item)
            <div class="border border-marun rounded-2xl p-5 bg-krem space-y-2.5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-marun/75">
                        <span class="font-medium">{{ $item->kategori ?? 'Info Umum' }}</span>
                        <span>•</span>
                        <span>{{ isset($item->created_at) ? \Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y, H:i') . ' WIB' : '' }}</span>
                    </div>

                    <form action="{{ route('admin.pengumuman.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1 rounded-lg border border-marun text-xs text-marun hover:bg-marun hover:text-krem transition cursor-pointer">
                            Hapus
                        </button>
                    </form>
                </div>

                <h3 class="text-lg font-semibold text-marun">{{ $item->judul }}</h3>
                <p class="text-sm text-marun/90 leading-relaxed whitespace-pre-line">{{ $item->isi }}</p>
            </div>
            @empty
            <div class="border border-marun rounded-2xl p-10 text-center text-sm text-marun/70">
                Belum ada pengumuman yang dipublikasikan.
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection