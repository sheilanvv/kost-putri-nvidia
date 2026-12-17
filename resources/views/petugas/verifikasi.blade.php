@extends('layouts.app')
@section('title', 'Verifikasi Pengaduan')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Verifikasi Pengaduan',
        'homeUrl' => route('petugas.dashboard'),
        'menus' => [
            ['label' => 'Dashboard Petugas', 'url' => route('petugas.dashboard')],
            ['label' => 'Verifikasi Pengaduan', 'url' => route('petugas.verifikasi')],
            ['label' => 'Riwayat Penanganan', 'url' => route('petugas.riwayat')],
            ['label' => 'Pesan & Pengumuman', 'url' => route('petugas.pesan_pengumuman')],
            ['label' => 'Keluar / Logout', 'url' => route('petugas.logout')],
        ],
    ])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4 text-marun">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kiri: Daftar Pengaduan Masuk -->
        <div class="lg:col-span-5 border border-marun rounded-2xl overflow-hidden bg-krem">
            <div class="px-5 py-3.5 border-b border-marun bg-marun/[0.04] flex items-center justify-between">
                <div class="flex items-center gap-2 font-medium text-lg text-marun">
                    <i data-lucide="list-checks" class="w-5 h-5"></i>
                    <span>Daftar Laporan ({{ $semuaPengaduan->count() }})</span>
                </div>
            </div>

            <div class="divide-y divide-marun max-h-[560px] overflow-y-auto">
                @forelse($semuaPengaduan as $item)
                <a href="{{ route('petugas.verifikasi', $item->id) }}"
                    class="block p-4 border-b border-marun last:border-b-0 transition hover:bg-marun/[0.04] {{ isset($detail) && $detail && $detail->id === $item->id ? 'bg-marun/[0.08]' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold text-marun">{{ $item->pelapor }} <span class="font-normal text-xs opacity-75">({{ $item->lokasi }})</span></p>
                        @php
                            $bg = match($item->status) {
                                'Selesai' => 'bg-[#8DF58C] text-marun',
                                'Belum diperbaiki' => 'bg-[#E52B2B] text-white',
                                default => 'bg-[#EFE365] text-marun',
                            };
                        @endphp
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium shrink-0 {{ $bg }}">
                            {{ $item->status }}
                        </span>
                    </div>
                    <p class="text-sm text-marun/85 mt-1 line-clamp-2">{{ $item->deskripsi }}</p>
                    <p class="text-xs text-marun/60 mt-1.5">
                        Kategori: {{ $item->kategori }} &bull; {{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y') }}
                    </p>
                </a>
                @empty
                <div class="p-8 text-center text-marun/70 text-sm">
                    Belum ada pengaduan yang masuk.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Kanan: Detail & Form Update Verifikasi Petugas -->
        <div class="lg:col-span-7 border border-marun rounded-2xl p-6 bg-krem">
            @if(!empty($detail))
                <div class="border-b border-marun pb-4 mb-5 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-2xl font-semibold text-marun">Detail Laporan #{{ $detail->id }}</h2>
                        <p class="text-sm text-marun/75 mt-0.5">
                            Dilaporkan oleh <strong>{{ $detail->pelapor }}</strong> ({{ $detail->nomor_kamar ?? $detail->lokasi }}) pada {{ \Carbon\Carbon::parse($detail->created_at)->translatedFormat('d F Y') }}
                        </p>
                    </div>
                    <span class="px-3.5 py-1 rounded-full border border-marun text-xs font-medium text-marun">
                        Kategori: {{ $detail->kategori }}
                    </span>
                </div>

                <!-- Informasi Kerusakan -->
                <div class="space-y-3 mb-6 text-sm">
                    <div class="p-4 rounded-xl border border-marun bg-marun/[0.02]">
                        <p class="text-xs uppercase tracking-wider text-marun/65 mb-1">Lokasi &amp; Deskripsi Kerusakan</p>
                        <p class="font-semibold text-base text-marun">{{ $detail->lokasi }}</p>
                        <p class="text-marun/90 mt-1">{{ $detail->deskripsi }}</p>
                    </div>

                    @if(!empty($detail->foto_kerusakan))
                    <div>
                        <p class="text-xs uppercase tracking-wider text-marun/65 mb-1.5">Foto Bukti Kerusakan dari Penyewa</p>
                        <img src="{{ asset('storage/' . $detail->foto_kerusakan) }}" alt="Foto Kerusakan"
                            class="max-h-60 rounded-xl border border-marun object-cover">
                    </div>
                    @endif
                </div>

                <!-- Form Verifikasi & Tindak Lanjut -->
                <form action="{{ route('petugas.verifikasi.update', $detail->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-medium text-marun mb-1">Status Penanganan</label>
                            <select name="status" required class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2.5 text-marun focus:outline-none">
                                <option value="Belum diperbaiki" {{ $detail->status === 'Belum diperbaiki' ? 'selected' : '' }}>Belum diperbaiki</option>
                                <option value="Dalam Perbaikan" {{ in_array($detail->status, ['Dalam Perbaikan', 'Sedang diperbaiki']) ? 'selected' : '' }}>Dalam Perbaikan</option>
                                <option value="Selesai" {{ $detail->status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-medium text-marun mb-1">Tingkat Prioritas</label>
                            <select name="prioritas" class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2.5 text-marun focus:outline-none">
                                @foreach(['Rendah', 'Sedang', 'Tinggi'] as $prio)
                                    <option value="{{ $prio }}" {{ ($detail->prioritas ?? 'Sedang') === $prio ? 'selected' : '' }}>{{ $prio }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-marun mb-1">Catatan / Tanggapan Petugas</label>
                        <textarea name="tanggapan" rows="3" placeholder="Tuliskan catatan hasil pengecekan atau perbaikan..."
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2.5 text-marun focus:outline-none">{{ $detail->tanggapan ?? '' }}</textarea>
                    </div>

                    <div>
                        <label class="block font-medium text-marun mb-1">Upload Bukti Perbaikan (Opsional)</label>
                        <input type="file" name="bukti_perbaikan" accept="image/*"
                            class="w-full border border-marun rounded-xl px-3.5 py-2 text-xs text-marun file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:bg-marun file:text-krem cursor-pointer">
                    </div>

                    <div class="pt-2 flex justify-end gap-3">
                        <a href="{{ route('petugas.dashboard') }}" class="px-5 py-2 border border-marun rounded-xl text-marun hover:bg-marun/5 transition">
                            Kembali
                        </a>
                        <button type="submit" class="px-6 py-2 bg-marun text-krem rounded-xl font-medium hover:opacity-90 transition cursor-pointer">
                            Simpan Verifikasi
                        </button>
                    </div>
                </form>
            @else
                <div class="py-20 text-center text-marun/70 space-y-2">
                    <p class="text-base font-medium text-marun">Belum ada laporan pengaduan yang dipilih.</p>
                    <p class="text-xs text-marun/75">Klik salah satu laporan di daftar sebelah kiri untuk melihat detail dan verifikasi.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection