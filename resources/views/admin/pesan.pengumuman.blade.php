@extends('layouts.app')
@section('title', 'Pengumuman & Pesan')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Pengumuman & Pesan',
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
<div class="max-w-7xl mx-auto px-6 py-6 text-marun space-y-8" x-data="{ targetTipe: 'umum' }">
    @if(session('success'))
    <div class="p-4 rounded-xl bg-[#8DF58C]/60 border border-marun text-marun font-medium">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-xl bg-red-100 border border-red-400 text-red-900">
        {{ $errors->first() }}
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Kiri: Form Buat Pengumuman / Pesan Pribadi -->
        <div class="lg:col-span-5 border-2 border-marun rounded-3xl overflow-hidden bg-krem shadow-sm">
            <div class="bg-marun text-krem px-6 py-4 font-semibold text-lg flex items-center gap-2">
                <i data-lucide="megaphone" class="w-5 h-5"></i>
                <span>Buat Pengumuman / Pesan</span>
            </div>
            <form action="{{ route('admin.pengumuman.store') }}" method="POST" class="p-6 space-y-4">
                @csrf

                <!-- Pilihan Tujuan -->
                <div>
                    <label class="block text-sm font-medium mb-1.5">Tujuan Pesan</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="targetTipe = 'umum'"
                            :class="targetTipe === 'umum' ? 'bg-marun text-krem' : 'bg-krem text-marun hover:bg-marun/5'"
                            class="py-2 px-3 rounded-xl border border-marun text-sm font-medium transition cursor-pointer">
                            Semua Penghuni
                        </button>
                        <button type="button" @click="targetTipe = 'personal'"
                            :class="targetTipe === 'personal' ? 'bg-marun text-krem' : 'bg-krem text-marun hover:bg-marun/5'"
                            class="py-2 px-3 rounded-xl border border-marun text-sm font-medium transition cursor-pointer">
                            Per Orang (Khusus)
                        </button>
                    </div>
                    <input type="hidden" name="target_tipe" :value="targetTipe">
                </div>

                <!-- Dropdown Pilih Penyewa (Muncul hanya jika Per Orang) -->
                <div x-show="targetTipe === 'personal'" style="display: none;">
                    <label class="block text-sm font-medium mb-1">Pilih Penghuni Kost</label>
                    <select name="user_id" :required="targetTipe === 'personal'"
                        class="w-full border border-marun rounded-xl px-4 py-2.5 bg-krem focus:outline-none">
                        <option value="">-- Pilih Nama Penghuni --</option>
                        @foreach($daftarPenyewa as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->name }} ({{ $p->nomor_kamar ?? 'Tanpa Kamar' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Kategori / Jenis Informasi (Muncul hanya jika Info Umum) -->
                <div x-show="targetTipe === 'umum'">
                    <label class="block text-sm font-medium mb-1">Jenis Informasi</label>
                    <select name="kategori" class="w-full border border-marun rounded-xl px-4 py-2.5 bg-krem focus:outline-none">
                        <option value="Info Umum">Info Umum</option>
                        <option value="Penting">Penting</option>
                        <option value="Pemeliharaan">Pemeliharaan / Perbaikan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Judul Pesan</label>
                    <input type="text" name="judul" required
                        :placeholder="targetTipe === 'umum' ? 'Contoh: Jadwal Pemeliharaan Fasilitas Kost' : 'Contoh: Pemberitahuan Khusus Penghuni'"
                        class="w-full border border-marun rounded-xl px-4 py-2.5 bg-transparent focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Isi Pesan / Pengumuman</label>
                    <textarea name="isi" rows="5" required placeholder="Tuliskan detail pesan atau pengumuman di sini..."
                        class="w-full border border-marun rounded-xl px-4 py-2.5 bg-transparent focus:outline-none"></textarea>
                </div>

                <button type="submit" class="w-full bg-marun text-krem py-3 rounded-xl font-semibold hover:opacity-90 transition cursor-pointer"
                    x-text="targetTipe === 'umum' ? 'Publikasikan ke Semua Penghuni' : 'Kirim Pesan Pribadi'">
                </button>
            </form>
        </div>

        <!-- Kanan: Riwayat Pengumuman & Pesan Terkirim -->
        <div class="lg:col-span-7 space-y-4">
            <h2 class="text-2xl font-semibold">Riwayat Pengumuman &amp; Pesan</h2>

            @forelse($pengumumans as $item)
                @php
                    $isPersonal = !empty($item->user_id);
                    $badgeColor = $isPersonal
                        ? 'bg-marun text-krem'
                        : match($item->kategori) {
                            'Penting' => 'bg-[#E52B2B] text-white',
                            'Pemeliharaan' => 'bg-[#EFE365] text-marun',
                            default => 'bg-marun/10 text-marun border border-marun/30',
                        };
                @endphp
                <div class="border border-marun rounded-2xl p-5 bg-krem shadow-sm flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-marun/20 pb-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $badgeColor }}">
                                {{ $isPersonal ? 'Pesan Khusus: ' . ($item->nama_penerima ?? 'Penyewa') . ' (' . ($item->kamar_penerima ?? '-') . ')' : $item->kategori }}
                            </span>
                            <span class="text-xs text-marun/70">
                                {{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y, H:i') }} WIB
                            </span>
                        </div>
                        <form action="{{ route('admin.pengumuman.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pesan atau pengumuman ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs px-3 py-1 rounded-lg border border-marun hover:bg-[#E52B2B] hover:text-white hover:border-[#E52B2B] transition cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                    <h3 class="text-xl font-bold">{{ $item->judul }}</h3>
                    <p class="text-sm leading-relaxed whitespace-pre-line text-marun/90">{{ $item->isi }}</p>
                </div>
            @empty
                <div class="border border-marun rounded-2xl p-10 text-center text-marun/60">
                    Belum ada pengumuman atau pesan yang dikirim.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection