@extends('layouts.app')
@section('title', 'Pesan & Pengumuman')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Pesan & Pengumuman',
        'homeUrl' => route('petugas.dashboard'),
        'menus' => [
            ['label' => 'Dashboard Petugas', 'url' => route('petugas.dashboard')],
            ['label' => 'Verifikasi Pengaduan', 'url' => route('petugas.verifikasi')],
            ['label' => 'Riwayat Penanganan', 'url' => route('petugas.riwayat')],
            ['label' => 'Pesan & Pengumuman', 'url' => route('petugas.pesan_pengumuman')],
            ['label' => 'Keluar / Logout', 'url' => route('petugas.logout')],
        ]
    ])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-4 space-y-8">
    @if(session('success'))
    <div class="p-4 rounded-xl bg-[#8DF58C]/60 border border-marun text-marun text-sm font-medium">
        {{ session('success') }}
    </div>
    @endif

    <!-- BAGIAN 1: ROOM CHAT PENYEWA -->
    <div class="border-2 border-marun rounded-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12 h-[540px]">
        <!-- Sidebar Daftar Kontak Penyewa -->
        <div class="md:col-span-4 border-b md:border-b-0 md:border-r border-marun flex flex-col min-h-0 bg-marun/[0.02]">
            <div class="px-5 py-3.5 border-b border-marun bg-marun text-krem flex items-center gap-2 font-medium text-lg shrink-0">
                <i data-lucide="messages-square" class="w-5 h-5"></i>
                <span>Room Chat Penyewa</span>
            </div>

            <div class="divide-y divide-marun/30 overflow-y-auto flex-1 min-h-0">
                @forelse($daftarPenyewa as $penyewa)
                @php
                    $isActive = $activePenyewa && $activePenyewa->id === $penyewa->id;
                @endphp
                <a href="{{ route('petugas.pesan_pengumuman', ['penyewa_id' => $penyewa->id]) }}"
                    class="flex items-center gap-3 px-4 py-3.5 transition {{ $isActive ? 'bg-marun text-krem' : 'hover:bg-marun/10 text-marun' }}">
                    <div class="w-10 h-10 rounded-full border {{ $isActive ? 'border-krem bg-krem/15' : 'border-marun bg-marun/10' }} flex items-center justify-center font-bold text-sm shrink-0">
                        {{ strtoupper(substr($penyewa->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-sm truncate">{{ $penyewa->name }}</p>
                        <p class="text-xs {{ $isActive ? 'text-krem/80' : 'text-marun/70' }}">
                            {{ $penyewa->nomor_kamar ?? 'Penyewa Kost' }}
                        </p>
                    </div>
                </a>
                @empty
                <div class="p-8 text-center text-sm text-marun/70">
                    Belum ada penyewa aktif.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Area Ruang Obrolan (Bubble Chat) -->
        <div class="md:col-span-8 flex flex-col h-full min-h-0 bg-krem">
            @if($activePenyewa)
                <!-- Header Room Chat -->
                <div class="px-5 py-3 border-b border-marun bg-marun/[0.04] flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-marun text-krem flex items-center justify-center font-bold text-sm">
                            {{ strtoupper(substr($activePenyewa->name, 0, 1)) }}
                        </div>
                        <div>
                            <h3 class="font-semibold text-base text-marun leading-tight">{{ $activePenyewa->name }}</h3>
                            <p class="text-xs text-marun/70">{{ $activePenyewa->nomor_kamar ?? 'Penghuni Kost' }}</p>
                        </div>
                    </div>
                    <span class="text-xs px-3 py-1 rounded-full border border-marun text-marun">Online</span>
                </div>

                <!-- Isi Bubble Chat (Bisa di-scroll) -->
                <div id="chatBoxPetugas" class="flex-1 min-h-0 p-5 overflow-y-auto space-y-3">
                    @forelse($chatMessages as $msg)
                    @php
                        $isPetugas = in_array($msg->role_pengirim ?? '', ['Petugas', 'Admin']);
                    @endphp
                    <div class="flex {{ $isPetugas ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[75%] rounded-2xl px-4 py-2.5 text-sm shadow-xs {{ $isPetugas ? 'bg-marun text-krem rounded-br-none' : 'border border-marun bg-white/70 text-marun rounded-bl-none' }}">
                            <p class="text-[11px] font-semibold mb-0.5 {{ $isPetugas ? 'text-krem/80' : 'text-marun/70' }}">
                                {{ $isPetugas ? 'Anda (Petugas)' : ($msg->nama_pengirim ?? $activePenyewa->name) }}
                            </p>
                            <p class="leading-relaxed whitespace-pre-line">{{ $msg->isi_pesan ?? $msg->isi ?? $msg->pesan ?? '-' }}</p>
                            <p class="text-[10px] mt-1 text-right {{ $isPetugas ? 'text-krem/70' : 'text-marun/60' }}">
                                {{ isset($msg->created_at) ? \Carbon\Carbon::parse($msg->created_at)->format('H:i') . ' • ' . \Carbon\Carbon::parse($msg->created_at)->translatedFormat('d M') : '' }}
                            </p>
                        </div>
                    </div>
                    @empty
                    <div class="h-full flex flex-col items-center justify-center text-center text-marun/60 text-sm">
                        <i data-lucide="message-circle" class="w-10 h-10 mb-2 opacity-50"></i>
                        <p>Belum ada percakapan dengan <strong>{{ $activePenyewa->name }}</strong>.</p>
                        <p class="text-xs mt-0.5">Mulai kirim pesan di bawah ini.</p>
                    </div>
                    @endforelse
                </div>

                <!-- Input Ketik Balasan di Bagian Bawah -->
                <form action="{{ route('petugas.pesan.balas') }}" method="POST" class="p-3.5 border-t border-marun bg-marun/[0.03] flex items-center gap-3 shrink-0">
                    @csrf
                    <input type="hidden" name="penerima_id" value="{{ $activePenyewa->id }}">
                    <input type="text" name="pesan" required autocomplete="off"
                        placeholder="Ketik balasan untuk {{ $activePenyewa->name }}..."
                        class="flex-1 bg-white/80 border border-marun rounded-full px-4 py-2.5 text-sm text-marun focus:outline-none">
                    <button type="submit" class="bg-marun text-krem px-5 py-2.5 rounded-full text-sm font-medium hover:opacity-90 transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                        <span>Kirim</span>
                        <i data-lucide="send" class="w-4 h-4"></i>
                    </button>
                </form>
            @else
                <div class="h-full flex items-center justify-center text-marun/70 text-sm">
                    Pilih penyewa di sebelah kiri untuk membuka room chat.
                </div>
            @endif
        </div>
    </div>

    <!-- BAGIAN 2: KELOLA PENGUMUMAN KOST -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 border border-marun rounded-2xl p-6">
            <h2 class="text-xl font-semibold text-marun mb-4 flex items-center gap-2">
                <i data-lucide="megaphone" class="w-5 h-5"></i>
                <span>Buat Pengumuman Baru</span>
            </h2>

            <form action="{{ route('petugas.pesan_pengumuman.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block font-medium text-marun mb-1">Judul Pengumuman</label>
                    <input type="text" name="judul" required placeholder="Contoh: Jadwal Pembersihan Toren Air"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2.5 text-marun focus:outline-none">
                </div>

                <div>
                    <label class="block font-medium text-marun mb-1">Isi Pengumuman</label>
                    <textarea name="isi" rows="3" required placeholder="Tuliskan informasi untuk seluruh penghuni kost..."
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2.5 text-marun focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-marun text-krem px-6 py-2.5 rounded-xl font-medium hover:opacity-90 transition cursor-pointer">
                        Publikasikan Pengumuman
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-7 border border-marun rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-marun bg-marun/[0.04] font-medium text-lg text-marun">
                Pengumuman Tayang ({{ $pengumumans->count() }})
            </div>

            <div class="divide-y divide-marun">
                @forelse($pengumumans as $item)
                <div class="p-4 hover:bg-marun/[0.02] transition">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-base text-marun">{{ $item->judul }}</h3>
                        <span class="text-xs text-marun/70 shrink-0">
                            {{ isset($item->created_at) ? \Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y') : '' }}
                        </span>
                    </div>
                    <p class="text-sm text-marun/90 mt-1">{{ $item->isi }}</p>
                </div>
                @empty
                <div class="py-10 text-center text-marun/70 text-sm">
                    Belum ada pengumuman yang dipublikasikan.
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const box = document.getElementById('chatBoxPetugas');
        if (box) box.scrollTop = box.scrollHeight;
    });
</script>
@endsection