@extends('layouts.app')

@section('title', 'Pengaduan Fasilitas')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Pengaduan Fasilitas',
        'homeUrl' => route('penyewa.dashboard'),
        'menus' => [
            ['label' => 'Dashboard Penyewa', 'url' => route('penyewa.dashboard')],
            ['label' => 'Kembali ke Beranda', 'url' => route('home')],
            ['label' => 'Form Pengaduan', 'url' => route('pengaduan.cek')],
            ['label' => 'Riwayat Pengaduan', 'url' => route('pengaduan.cek', ['tab' => 'update'])],
            ['label' => 'Tagihan Pembayaran', 'url' => route('penyewa.tagihan')],
            ['label' => 'Pesan & Pengumuman', 'url' => route('penyewa.pesan_pengumuman')],
            ['label' => 'Keluar / Logout', 'url' => route('logout')],
        ]
    ])
@endsection

@section('content')
<div class="w-full max-w-6xl mx-auto px-4 sm:px-6 py-4">

    @if(session('success'))
    <div class="mb-5 px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm flex items-center justify-between">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error') || session('error_msg'))
    <div class="mb-5 px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ session('error') ?? session('error_msg') }}
    </div>
    @endif

    <!-- TOMBOL TAB NAVIGASI -->
    <div class="flex flex-wrap gap-3 mb-6">
        <a href="{{ route('pengaduan.cek') }}"
           class="px-6 py-2.5 rounded-full text-sm sm:text-base font-medium border border-marun transition {{ ($tab ?? 'form') !== 'update' ? 'bg-marun text-krem' : 'bg-krem text-marun hover:bg-marun/5' }}">
            Form Pengaduan
        </a>
        <a href="{{ route('pengaduan.cek', ['tab' => 'update']) }}"
           class="px-6 py-2.5 rounded-full text-sm sm:text-base font-medium border border-marun transition {{ ($tab ?? 'form') === 'update' ? 'bg-marun text-krem' : 'bg-krem text-marun hover:bg-marun/5' }}">
            Riwayat &amp; Update Pengaduan
        </a>
    </div>

    @if(($tab ?? 'form') !== 'update')
        <!-- TAB 1: FORM PENGADUAN -->
        <div class="border border-marun rounded-3xl overflow-hidden bg-krem shadow-sm">
            <div class="bg-marun text-krem px-6 py-4 flex items-center gap-2.5 text-lg font-medium">
                <i data-lucide="file-warning" class="w-5 h-5"></i>
                <span>Ajukan Keluhan / Kerusakan Fasilitas</span>
            </div>

            <form action="{{ route('pengaduan.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-5 text-marun">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Nama Pelapor</label>
                        <input type="text" value="{{ $user->name ?? session('penyewa_name', 'Penyewa') }}" readonly
                            class="w-full px-4 py-2.5 rounded-xl border border-marun/50 bg-marun/5 text-marun/80 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Nomor Kamar</label>
                        <input type="text" value="{{ $user->nomor_kamar ?? 'Kamar 1' }}" readonly
                            class="w-full px-4 py-2.5 rounded-xl border border-marun/50 bg-marun/5 text-marun/80 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Kategori Kerusakan</label>
                        <select name="kategori" required
                            class="w-full px-4 py-2.5 rounded-xl border border-marun bg-krem text-marun text-sm focus:outline-none">
                            <option value="Fasilitas Kamar">Fasilitas Kamar (Kasur, Lemari, Pintu, Jendela)</option>
                            <option value="Kamar Mandi & Air">Kamar Mandi &amp; Saluran Air</option>
                            <option value="Listrik & AC">Listrik, Lampu &amp; AC</option>
                            <option value="WiFi & Internet">WiFi &amp; Internet</option>
                            <option value="Kebersihan & Umum">Kebersihan &amp; Area Umum</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1.5">Tingkat Prioritas</label>
                        <select name="prioritas" required
                            class="w-full px-4 py-2.5 rounded-xl border border-marun bg-krem text-marun text-sm focus:outline-none">
                            <option value="Rendah">Rendah (Tidak Mendesak)</option>
                            <option value="Sedang" selected>Sedang (Perlu Penanganan)</option>
                            <option value="Tinggi">Tinggi (Darurat / Segera)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Deskripsi Keluhan</label>
                    <textarea name="deskripsi" rows="4" required placeholder="Jelaskan detail kerusakan atau keluhan yang dialami..."
                        class="w-full px-4 py-3 rounded-xl border border-marun bg-krem text-marun text-sm focus:outline-none"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Foto Bukti (Opsional)</label>
                    <input type="file" name="foto" accept="image/*"
                        class="w-full px-4 py-2 rounded-xl border border-marun bg-krem text-marun text-sm file:mr-4 file:py-1.5 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-marun file:text-krem hover:file:opacity-90">
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit"
                        class="bg-marun text-krem px-8 py-3 rounded-full text-sm sm:text-base font-medium hover:opacity-90 transition cursor-pointer">
                        Kirim Pengaduan
                    </button>
                </div>
            </form>
        </div>
    @else
        <!-- TAB 2: RIWAYAT PENGADUAN -->
        <div class="border border-marun rounded-3xl overflow-hidden bg-krem shadow-sm">
            <div class="bg-marun text-krem px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5 text-lg font-medium">
                    <i data-lucide="history" class="w-5 h-5"></i>
                    <span>Riwayat &amp; Status Pengaduan Saya</span>
                </div>
                <a href="{{ route('pengaduan.cek') }}" class="text-xs sm:text-sm underline hover:opacity-80">
                    + Buat Baru
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-center text-marun border-collapse">
                    <thead>
                        <tr class="border-b border-marun bg-marun/5">
                            <th class="py-3 px-4 border-r border-marun font-semibold">No</th>
                            <th class="py-3 px-4 border-r border-marun font-semibold">Tanggal</th>
                            <th class="py-3 px-4 border-r border-marun font-semibold">Kategori</th>
                            <th class="py-3 px-4 border-r border-marun font-semibold">Deskripsi</th>
                            <th class="py-3 px-4 border-r border-marun font-semibold">Prioritas</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-marun/40">
                        @forelse($riwayatPengaduan as $index => $item)
                        @php
                            $st = $item->status ?? 'Menunggu';
                        @endphp
                        <tr>
                            <td class="py-3.5 px-4 border-r border-marun/40">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4 border-r border-marun/40">
                                {{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4 border-r border-marun/40 font-medium">
                                {{ $item->kategori ?? $item->judul ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 border-r border-marun/40 text-left">
                                {{ $item->deskripsi ?? $item->isi ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 border-r border-marun/40">{{ $item->prioritas ?? 'Sedang' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ in_array(strtolower($st), ['selesai', 'ditangani']) ? 'bg-[#8DF58C] text-marun' : 'bg-[#EFE365] text-marun' }}">
                                    {{ $st }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-marun/60">
                                Belum ada pengaduan yang diajukan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection