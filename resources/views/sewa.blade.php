@extends('layouts.app')
@section('title', 'Sewa Kost')

@section('navbar')
@include('components.navbar-public')
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-6 py-8" x-data="{
    activeSlide: 0,
    slides: [
        'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=800&q=80'
    ],
    openKategori: false,
    kategori: 'Kategori',
    isLoggedIn: {{ session('user_id') ? 'true' : 'false' }},
    openBooking: {{ (session('user_id') && request('booking')) ? 'true' : 'false' }}
}">
    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-yellow-100 text-yellow-900 border border-yellow-400 text-lg font-sans">
        {{ session('success') }}
    </div>
    @endif

    @if(isset($bookingUser) && $bookingUser)
    @if($bookingUser->status === 'Menunggu')
    <div class="mb-8 p-5 rounded-2xl bg-[#EFE365]/60 border-2 border-marun text-marun flex items-center gap-4">
        <i data-lucide="clock" class="w-8 h-8 shrink-0"></i>
        <div>
            <p class="text-xl font-bold">Status Booking: Menunggu Verifikasi Admin</p>
            <p class="text-base">Pengajuan booking kamar <strong>{{ $bookingUser->kategori_kamar }}</strong> atas nama <strong>{{ $bookingUser->nama }}</strong> sedang diperiksa oleh Admin.</p>
        </div>
    </div>
    @elseif($bookingUser->status === 'Berhasil')
    <div class="mb-8 p-6 rounded-2xl bg-marun text-krem shadow-lg border-2 border-marun flex flex-col md:flex-row items-center justify-between gap-4">
        <div>
            <p class="text-2xl font-semibold">Selamat! Booking Anda Telah Di-ACC Admin</p>
            <p class="text-base opacity-90 mt-1">
                Halo <strong>{{ $bookingUser->nama }}</strong>{{ isset($userPenyewa) && $userPenyewa->nomor_kamar ? ' (' . $userPenyewa->nomor_kamar . ')' : '' }}, pengajuan sewa kamar Anda telah disetujui. Silakan masuk ke akun Anda untuk mengakses Dashboard Penyewa.
            </p>
        </div>
        <a href="{{ route('login') }}" class="bg-krem text-marun px-6 py-2.5 rounded-xl font-semibold text-base hover:opacity-90 transition shrink-0">
            Masuk ke Dashboard &rarr;
        </a>
    </div>
    @elseif($bookingUser->status === 'Gagal')
    <div class="mb-8 p-6 rounded-2xl bg-[#E52B2B] text-white shadow-md border-2 border-marun flex items-center gap-4">
        <i data-lucide="x-circle" class="w-10 h-10 shrink-0"></i>
        <div>
            <p class="text-2xl font-bold">Maaf, Pengajuan Booking Anda Ditolak</p>
            <p class="text-base opacity-95 mt-1">Pengajuan penyewaan kamar atas nama <strong>{{ $bookingUser->nama }}</strong> ({{ $bookingUser->email }}) ditolak oleh Admin. Silakan hubungi kontak kost (085702372226) atau ajukan ulang booking.</p>
        </div>
    </div>
    @endif
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <!-- Kiri: Slider Gambar Kamar -->
        <div class="lg:col-span-5 flex flex-col items-center">
            <img :src="slides[activeSlide]" alt="Interior Kamar" class="w-full h-96 object-cover shadow-sm">
            <!-- 5 Indikator Bulat -->
            <div class="flex items-center gap-4 mt-5">
                <template x-for="(slide, index) in slides" :key="index">
                    <button @click="activeSlide = index"
                        :class="activeSlide === index ? 'bg-marun' : 'bg-transparent'"
                        class="w-6 h-6 rounded-full border-2 border-marun transition"></button>
                </template>
            </div>
        </div>

        <!-- Kanan: Kotak Harga, Kategori, Booking & Fasilitas -->
        <div class="lg:col-span-7 border-2 border-marun rounded-2xl p-8">
            <div class="border-b border-marun pb-4">
                <p class="text-3xl md:text-4xl font-sans font-bold text-marun">
                    Rp. 1.300.000.00<span class="font-serif font-normal text-3xl">/bulan</span>
                </p>
            </div>

            <!-- Tombol Kategori & Booking -->
            <div class="mt-6">
                <div class="flex flex-wrap items-center gap-4 relative">
                    <!-- Dropdown Kategori -->
                    <div class="relative">
                        <button type="button" @click="openKategori = !openKategori"
                            class="border border-marun rounded-xl px-6 py-2.5 text-2xl flex items-center gap-4 min-w-[190px] justify-between hover:bg-marun/5">
                            <span x-text="kategori"></span>
                            <span class="text-sm" x-text="openKategori ? '▼' : '▶'"></span>
                        </button>

                        <div x-show="openKategori" @click.away="openKategori = false"
                            class="absolute left-0 mt-1 w-full bg-krem border border-marun rounded-xl shadow-lg z-20 overflow-hidden">
                            <button type="button" @click="kategori = 'Kamar atas'; openKategori = false"
                                class="w-full text-center py-2.5 text-xl border-b border-marun/40 hover:bg-marun hover:text-krem transition">
                                Kamar atas
                            </button>
                            <button type="button" @click="kategori = 'Kamar bawah'; openKategori = false"
                                class="w-full text-center py-2.5 text-xl hover:bg-marun hover:text-krem transition">
                                Kamar bawah
                            </button>
                        </div>
                    </div>

                    <!-- Tombol BOOKING: Nonaktif sebelum kategori dipilih; jika sudah pilih tapi belum login -> ke /login -->
                    <button type="button"
                        @click="
                            if (kategori === 'Kategori') return;
                            if (!isLoggedIn) {
                                window.location.href = '{{ route('login') }}';
                            } else {
                                openBooking = true;
                            }
                        "
                        :disabled="kategori === 'Kategori'"
                        :class="kategori === 'Kategori' 
                            ? 'opacity-40 cursor-not-allowed border-marun/60' 
                            : 'hover:bg-marun hover:text-krem cursor-pointer'"
                        class="border border-marun rounded-xl px-8 py-2.5 text-2xl font-sans font-bold tracking-wide transition">
                        BOOKING
                    </button>
                </div>

                <!-- Keterangan kecil -->
                <p x-show="kategori === 'Kategori'" class="text-sm text-marun/80 mt-2 font-sans">
                    * Silakan pilih kategori kamar terlebih dahulu sebelum melakukan booking.
                </p>
                <p x-show="kategori !== 'Kategori' && !isLoggedIn" style="display: none;" class="text-sm text-marun/80 mt-2 font-sans">
                    * Anda belum login. Klik BOOKING untuk masuk ke akun terlebih dahulu.
                </p>
            </div>

            <!-- Fasilitas -->
            <div class="mt-8">
                <h3 class="text-2xl mb-4">Fasilitas :</h3>
                <div class="grid grid-cols-2 gap-y-4 gap-x-6 text-lg">
                    <div class="flex items-center gap-3"><i data-lucide="air-vent" class="w-5 h-5"></i> AC</div>
                    <div class="flex items-center gap-3"><i data-lucide="utensils" class="w-5 h-5"></i> Dapur Bersama</div>
                    <div class="flex items-center gap-3"><i data-lucide="bed-single" class="w-5 h-5"></i> Kasur</div>
                    <div class="flex items-center gap-3"><i data-lucide="bath" class="w-5 h-5"></i> Kamar Mandi dalam</div>
                    <div class="flex items-center gap-3"><i data-lucide="door-closed" class="w-5 h-5"></i> Lemari</div>
                    <div class="flex items-center gap-3"><i data-lucide="zap" class="w-5 h-5"></i> Listrik Per Kamar</div>
                    <div class="flex items-center gap-3"><i data-lucide="table" class="w-5 h-5"></i> Meja</div>
                    <div class="flex items-center gap-3"><i data-lucide="wifi" class="w-5 h-5"></i> Wifi</div>
                    <div class="flex items-center gap-3"><i data-lucide="flip-horizontal-2" class="w-5 h-5"></i> Cermin</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form Booking & Pembayaran (Hanya tampil jika sudah login) -->
    @if(session('user_id'))
    <div x-show="openBooking" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-3xl font-semibold mb-4">Formulir Penyewaan & Pembayaran</h3>
            <form action="{{ route('booking.store') }}" method="POST" class="space-y-4 text-lg">
                @csrf
                <div>
                    <label class="block mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" value="{{ session('user_name') }}" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block mb-1">Nomor Telepon (WhatsApp)</label>
                    <input type="text" name="no_hp" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block mb-1">Email</label>
                    <input type="email" name="email" value="{{ session('user_email') }}" readonly class="w-full bg-marun/5 border border-marun rounded-lg px-3 py-2 cursor-not-allowed">
                </div>
                <div>
                    <label class="block mb-1">Kategori Kamar</label>
                    <select name="kategori_kamar" class="w-full bg-krem border border-marun rounded-lg px-3 py-2">
                        <option value="Kamar atas" :selected="kategori === 'Kamar atas'">Kamar atas</option>
                        <option value="Kamar bawah" :selected="kategori === 'Kamar bawah'">Kamar bawah</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1">Metode Pembayaran</label>
                    <select name="metode_pembayaran" required class="w-full bg-krem border border-marun rounded-lg px-3 py-2">
                        <option value="Transfer Bank">Transfer Bank (BCA / Mandiri - Rp. 1.300.000)</option>
                        <option value="QRIS">QRIS Instan (Rp. 1.300.000)</option>
                    </select>
                </div>
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" @click="openBooking = false" class="px-5 py-1.5 border border-marun rounded-xl">Batal</button>
                    <button type="submit" class="px-6 py-1.5 bg-marun text-krem rounded-xl">Bayar & Booking</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection