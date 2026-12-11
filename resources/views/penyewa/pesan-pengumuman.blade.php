@extends('layouts.app')
@section('title', 'Pesan & Pengumuman')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => '...', // Sesuaikan judul masing-masing halaman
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
<div class="max-w-7xl mx-auto px-6 py-4 space-y-6">
    @if(session('success'))
    <div class="p-4 rounded-xl bg-[#8DF58C]/60 border border-marun text-marun text-sm font-medium">
        {{ session('success') }}
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kiri (7 Kolom): Room Chat dengan Petugas Kost -->
        <div class="lg:col-span-7 border-2 border-marun rounded-2xl overflow-hidden flex flex-col h-[540px] min-h-0 bg-krem">
            <div class="px-5 py-3.5 border-b border-marun bg-marun text-krem flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-krem text-marun flex items-center justify-center font-bold text-sm">
                        P
                    </div>
                    <div>
                        <h2 class="font-semibold text-base leading-tight">Petugas Kost Putri NVIDIA</h2>
                        <p class="text-xs text-krem/80">Layanan Bantuan & Komunikasi Penghuni</p>
                    </div>
                </div>
                <span class="text-xs px-3 py-1 rounded-full border border-krem/60">Room Chat</span>
            </div>

            <div id="chatBoxPenyewa" class="flex-1 min-h-0 p-5 overflow-y-auto space-y-3">
                @forelse($pesans as $msg)
                @php
                    $isMe = ($msg->pengirim_id ?? null) == ($user->id ?? session('penyewa_id'));
                @endphp
                <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[78%] rounded-2xl px-4 py-2.5 text-sm shadow-xs {{ $isMe ? 'bg-marun text-krem rounded-br-none' : 'border border-marun bg-white/75 text-marun rounded-bl-none' }}">
                        <p class="text-[11px] font-semibold mb-0.5 {{ $isMe ? 'text-krem/80' : 'text-marun/75' }}">
                            {{ $isMe ? 'Anda (' . ($user->nomor_kamar ?? '-') . ')' : ($msg->nama_pengirim ?? 'Petugas Kost') }}
                        </p>
                        <p class="leading-relaxed whitespace-pre-line">{{ $msg->isi_pesan ?? $msg->isi ?? $msg->pesan ?? '-' }}</p>
                        <p class="text-[10px] mt-1 text-right {{ $isMe ? 'text-krem/70' : 'text-marun/60' }}">
                            {{ isset($msg->created_at) ? \Carbon\Carbon::parse($msg->created_at)->format('H:i') . ' • ' . \Carbon\Carbon::parse($msg->created_at)->translatedFormat('d M') : '' }}
                        </p>
                    </div>
                </div>
                @empty
                <div class="h-full flex flex-col items-center justify-center text-center text-marun/60 text-sm">
                    <i data-lucide="message-circle" class="w-10 h-10 mb-2 opacity-50"></i>
                    <p>Belum ada pesan dengan petugas.</p>
                    <p class="text-xs mt-0.5">Ketik pesan di bawah untuk mulai menghubungi petugas kost.</p>
                </div>
                @endforelse
            </div>

            <form action="{{ route('penyewa.pesan.store') }}" method="POST" class="p-3.5 border-t border-marun bg-marun/[0.03] flex items-center gap-3 shrink-0">
                @csrf
                <input type="text" name="pesan" required autocomplete="off"
                    placeholder="Ketik pesan untuk petugas kost..."
                    class="flex-1 bg-white/80 border border-marun rounded-full px-4 py-2.5 text-sm text-marun focus:outline-none">
                <button type="submit" class="bg-marun text-krem px-5 py-2.5 rounded-full text-sm font-medium hover:opacity-90 transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                    <span>Kirim</span>
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <!-- Kanan (5 Kolom): Pengumuman Kost -->
        <div class="lg:col-span-5 border border-marun rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-marun bg-marun/[0.04] flex items-center gap-2 font-medium text-lg text-marun">
                <i data-lucide="megaphone" class="w-5 h-5"></i>
                <span>Pengumuman Kost ({{ $pengumumans->count() }})</span>
            </div>

            <div class="divide-y divide-marun max-h-[485px] overflow-y-auto">
                @forelse($pengumumans as $item)
                <div class="p-5 hover:bg-marun/[0.02] transition">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-base text-marun">{{ $item->judul }}</h3>
                        <span class="text-xs text-marun/70 shrink-0">
                            {{ isset($item->created_at) ? \Carbon\Carbon::parse($item->created_at)->translatedFormat('d F Y') : '' }}
                        </span>
                    </div>
                    <p class="text-sm text-marun/90 mt-1.5 leading-relaxed">{{ $item->isi }}</p>
                </div>
                @empty
                <div class="py-12 text-center text-marun/70 text-sm">
                    Belum ada pengumuman terbaru dari petugas kost.
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const box = document.getElementById('chatBoxPenyewa');
        if (box) box.scrollTop = box.scrollHeight;
    });
</script>
@endsection