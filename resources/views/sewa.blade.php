@extends('layouts.app')
@section('title', 'Sewa Kost')

@section('navbar')
@include('components.navbar-public')
@endsection

@section('content')
@php
    $emailLogin = session('penyewa_email') ?? session('user_email');
    $idLogin = session('penyewa_id') ?? session('user_id');

    $cekBooking = $bookingUser ?? null;
    if (!$cekBooking && $emailLogin && \Illuminate\Support\Facades\Schema::hasTable('bookings')) {
        $cekBooking = \Illuminate\Support\Facades\DB::table('bookings')
            ->where('email', $emailLogin)
            ->orderBy('id', 'desc')
            ->first();
    }

    $userPenyewaData = $userPenyewa ?? ($idLogin ? \App\Models\User::find($idLogin) : null);
    $statusBooking = strtolower(trim($cekBooking->status ?? ''));
    $bookingMenungguVerifikasi = in_array($statusBooking, ['menunggu', 'menunggu verifikasi'], true);
    $bookingBerhasil = in_array($statusBooking, ['berhasil', 'diterima', 'disetujui'], true);
    $bookingGagal = in_array($statusBooking, ['gagal', 'ditolak'], true);

    // Ambil semua nomor kamar yang sudah terpakai (dari Penyewa aktif & Booking yang Berhasil/Menunggu)
    $kamarUser = \Illuminate\Support\Facades\DB::table('users')
        ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
        ->whereNotNull('nomor_kamar')
        ->where('nomor_kamar', '!=', '')
        ->pluck('nomor_kamar')
        ->map(fn($k) => strtolower(trim($k)))
        ->toArray();

    $kamarBooking = (\Illuminate\Support\Facades\Schema::hasTable('bookings') && \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'nomor_kamar'))
        ? \Illuminate\Support\Facades\DB::table('bookings')
            ->whereIn('status', ['Berhasil', 'Diterima', 'Disetujui', 'Menunggu', 'Pending'])
            ->whereNotNull('nomor_kamar')
            ->where('nomor_kamar', '!=', '')
            ->pluck('nomor_kamar')
            ->map(fn($k) => strtolower(trim($k)))
            ->toArray()
        : [];

    $kamarTerpakai = array_unique(array_merge($kamarUser, $kamarBooking));

    // Daftar lengkap 13 kamar (Kamar 1-6 Bawah, Kamar 7-13 Atas)
    $semuaKamar = [
        ['nomor' => 'Kamar 1',  'kategori' => 'Kamar bawah'],
        ['nomor' => 'Kamar 2',  'kategori' => 'Kamar bawah'],
        ['nomor' => 'Kamar 3',  'kategori' => 'Kamar bawah'],
        ['nomor' => 'Kamar 4',  'kategori' => 'Kamar bawah'],
        ['nomor' => 'Kamar 5',  'kategori' => 'Kamar bawah'],
        ['nomor' => 'Kamar 6',  'kategori' => 'Kamar bawah'],
        ['nomor' => 'Kamar 7',  'kategori' => 'Kamar atas'],
        ['nomor' => 'Kamar 8',  'kategori' => 'Kamar atas'],
        ['nomor' => 'Kamar 9',  'kategori' => 'Kamar atas'],
        ['nomor' => 'Kamar 10', 'kategori' => 'Kamar atas'],
        ['nomor' => 'Kamar 11', 'kategori' => 'Kamar atas'],
        ['nomor' => 'Kamar 12', 'kategori' => 'Kamar atas'],
        ['nomor' => 'Kamar 13', 'kategori' => 'Kamar atas'],
    ];

    // Filter: kamar yang sudah terisi otomatis hilang dari daftar
    $kamarTersedia = array_values(array_filter($semuaKamar, function ($item) use ($kamarTerpakai) {
        return !in_array(strtolower($item['nomor']), $kamarTerpakai, true);
    }));
@endphp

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
    kategori: '',
    nomorKamar: '',
    labelPilihan: 'Kategori dan Pilih Kamar',
    isLoggedIn: {{ $idLogin ? 'true' : 'false' }},
    openBooking: {{ ($idLogin && request('booking')) ? 'true' : 'false' }}
}">
    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-yellow-100 text-yellow-900 border border-yellow-400 text-lg font-sans">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="mb-6 p-4 rounded-xl bg-red-100 text-red-900 border border-red-400 text-base font-sans">
        {{ $errors->first() }}
    </div>
    @endif

    @if(session('info'))
    <div class="mb-6 p-4 rounded-xl bg-blue-100 text-blue-900 border border-blue-400 text-lg font-sans">
        {{ session('info') }}
    </div>
    @endif

    @if($cekBooking)
        @if($bookingMenungguVerifikasi)
        <div class="mb-8 p-5 rounded-2xl bg-[#EFE365]/60 border-2 border-marun text-marun flex items-center gap-4">
            <i data-lucide="clock" class="w-8 h-8 shrink-0"></i>
            <div>
                <p class="text-xl font-bold">Status Booking: Menunggu Verifikasi Admin</p>
                <p class="text-base">Pengajuan booking kamar <strong>{{ $cekBooking->nomor_kamar ?? $cekBooking->kategori_kamar ?? '' }}</strong> atas nama <strong>{{ $cekBooking->nama ?? session('penyewa_name') }}</strong> sedang diperiksa oleh Admin.</p>
            </div>
        </div>
        @elseif($bookingBerhasil)
        <div class="mb-8 p-6 rounded-2xl bg-marun text-krem shadow-lg border-2 border-marun flex flex-col md:flex-row items-center justify-between gap-4">
            <div>
                <p class="text-2xl font-semibold">Selamat! Booking Anda Telah Di-ACC Admin</p>
                <p class="text-base opacity-90 mt-1">
                    Halo <strong>{{ $cekBooking->nama ?? session('penyewa_name') }}</strong>{{ $userPenyewaData && $userPenyewaData->nomor_kamar ? ' (' . $userPenyewaData->nomor_kamar . ')' : '' }}, pengajuan sewa kamar Anda telah disetujui. Silakan masuk ke Dashboard Penyewa untuk menyelesaikan pembayaran via Midtrans.
                </p>
            </div>
            <a href="{{ route('penyewa.dashboard') }}" class="bg-krem text-marun px-6 py-2.5 rounded-xl font-semibold text-base hover:opacity-90 transition shrink-0">
                Masuk ke Dashboard &rarr;
            </a>
        </div>
        @elseif($bookingGagal)
        <div class="mb-8 p-6 rounded-2xl bg-[#E52B2B] text-white shadow-md border-2 border-marun flex items-center gap-4">
            <i data-lucide="x-circle" class="w-10 h-10 shrink-0"></i>
            <div>
                <p class="text-2xl font-bold">Maaf, Pengajuan Booking Anda Ditolak</p>
                <p class="text-base opacity-95 mt-1">Pengajuan penyewaan kamar atas nama <strong>{{ $cekBooking->nama ?? session('penyewa_name') }}</strong> ({{ $cekBooking->email }}) ditolak oleh Admin. Silakan hubungi kontak kost (085702372226) atau ajukan ulang booking.</p>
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

        <!-- Kanan: Kotak Harga, Kategori & Pilih Kamar, Booking & Fasilitas -->
        <div class="lg:col-span-7 border-2 border-marun rounded-2xl p-8">
            <div class="border-b border-marun pb-4">
                <p class="text-3xl md:text-4xl font-sans font-bold text-marun">
                    Rp. 1.300.000.00<span class="font-serif font-normal text-3xl">/bulan</span>
                </p>
            </div>

            <!-- Tombol Kategori dan Pilih Kamar & Booking -->
            <div class="mt-6">
                <div class="flex flex-wrap items-center gap-4 relative">
                    <!-- Dropdown Kategori dan Pilih Kamar -->
                    <div class="relative">
                        <button type="button" @click="openKategori = !openKategori"
                            {{ $bookingMenungguVerifikasi ? 'disabled' : '' }}
                            class="border border-marun rounded-xl px-5 py-2.5 text-xl flex items-center gap-4 min-w-[280px] justify-between {{ $bookingMenungguVerifikasi ? 'opacity-50 cursor-not-allowed' : 'hover:bg-marun/5' }}">
                            <span x-text="labelPilihan"></span>
                            <span class="text-sm" x-text="openKategori ? '▼' : '▶'"></span>
                        </button>

                        <div x-show="openKategori" @click.away="openKategori = false" style="display: none;"
                            class="absolute left-0 mt-1 w-full min-w-[300px] max-h-72 overflow-y-auto bg-krem border border-marun rounded-xl shadow-lg z-20">
                            
                            <!-- Grup Kamar Bawah (Kamar 1 - 6) -->
                            <div class="px-4 py-1.5 bg-marun/10 text-xs font-sans font-bold uppercase tracking-wider text-marun border-b border-marun/30">
                                Kamar Bawah (Kamar 1 – 6)
                            </div>
                            @php $adaBawah = false; @endphp
                            @foreach($kamarTersedia as $km)
                                @if($km['kategori'] === 'Kamar bawah')
                                    @php $adaBawah = true; @endphp
                                    <button type="button"
                                        @click="kategori = '{{ $km['kategori'] }}'; nomorKamar = '{{ $km['nomor'] }}'; labelPilihan = '{{ $km['nomor'] }} ({{ $km['kategori'] }})'; openKategori = false"
                                        class="w-full text-left px-4 py-2.5 text-lg border-b border-marun/20 hover:bg-marun hover:text-krem transition flex justify-between items-center">
                                        <span>{{ $km['nomor'] }}</span>
                                        <span class="text-xs opacity-75">Kamar bawah</span>
                                    </button>
                                @endif
                            @endforeach
                            @if(!$adaBawah)
                                <div class="px-4 py-2.5 text-sm opacity-60 font-sans border-b border-marun/20">Semua kamar bawah sudah terisi</div>
                            @endif

                            <!-- Grup Kamar Atas (Kamar 7 - 13) -->
                            <div class="px-4 py-1.5 bg-marun/10 text-xs font-sans font-bold uppercase tracking-wider text-marun border-b border-marun/30">
                                Kamar Atas (Kamar 7 – 13)
                            </div>
                            @php $adaAtas = false; @endphp
                            @foreach($kamarTersedia as $km)
                                @if($km['kategori'] === 'Kamar atas')
                                    @php $adaAtas = true; @endphp
                                    <button type="button"
                                        @click="kategori = '{{ $km['kategori'] }}'; nomorKamar = '{{ $km['nomor'] }}'; labelPilihan = '{{ $km['nomor'] }} ({{ $km['kategori'] }})'; openKategori = false"
                                        class="w-full text-left px-4 py-2.5 text-lg border-b border-marun/20 hover:bg-marun hover:text-krem transition flex justify-between items-center">
                                        <span>{{ $km['nomor'] }}</span>
                                        <span class="text-xs opacity-75">Kamar atas</span>
                                    </button>
                                @endif
                            @endforeach
                            @if(!$adaAtas)
                                <div class="px-4 py-2.5 text-sm opacity-60 font-sans">Semua kamar atas sudah terisi</div>
                            @endif
                        </div>
                    </div>

                    <!-- Tombol BOOKING / MENUNGGU VERIFIKASI -->
                    @if($bookingMenungguVerifikasi)
                    <button type="button" disabled
                        class="bg-[#EFE365] text-marun border border-marun px-8 py-2.5 rounded-xl text-xl font-sans font-bold tracking-wide cursor-not-allowed">
                        MENUNGGU VERIFIKASI
                    </button>
                    @else
                    <button type="button"
                        @click="
                            if (!nomorKamar) return;
                            if (!isLoggedIn) {
                                window.location.href = '{{ route('login') }}';
                            } else {
                                openBooking = true;
                            }
                        "
                        :disabled="!nomorKamar"
                        :class="!nomorKamar
                            ? 'opacity-40 cursor-not-allowed border-marun/60' 
                            : 'hover:bg-marun hover:text-krem cursor-pointer'"
                        class="border border-marun rounded-xl px-8 py-2.5 text-2xl font-sans font-bold tracking-wide transition">
                        BOOKING
                    </button>
                    @endif
                </div>

                @if($bookingMenungguVerifikasi)
                <div class="mt-3 p-3.5 rounded-xl border border-marun bg-marun/5 text-sm text-marun font-sans">
                    Pengajuan sewa kamar Anda sudah masuk dan sedang <strong>Menunggu Verifikasi Admin</strong>. Setelah di-ACC, Anda dapat membuka Dashboard Penyewa untuk melakukan pembayaran via Midtrans.
                </div>
                @else
                <p x-show="!nomorKamar" class="text-sm text-marun/80 mt-2 font-sans">
                    - Silakan pilih <strong>Kategori dan Pilih Kamar</strong> terlebih dahulu (Kamar 1–6: Bawah, Kamar 7–13: Atas).
                </p>
                <p x-show="nomorKamar && !isLoggedIn" style="display: none;" class="text-sm text-marun/80 mt-2 font-sans">
                    - Anda belum login. Klik BOOKING untuk masuk ke akun terlebih dahulu.
                </p>
                @endif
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

    <!-- Modal Form Pengajuan Booking (Pembayaran via Midtrans setelah di-ACC Admin) -->
    @if($idLogin)
    <div x-show="openBooking" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-3xl font-semibold mb-4">Formulir Pengajuan Sewa</h3>
            <form action="{{ route('booking.store') }}" method="POST" class="space-y-4 text-lg">
                @csrf
                <div>
                    <label class="block mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" value="{{ session('penyewa_name') ?? session('user_name') }}" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block mb-1">Nomor Telepon (WhatsApp)</label>
                    <input type="text" name="no_hp" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block mb-1">Email</label>
                    <input type="email" name="email" value="{{ $emailLogin }}" readonly class="w-full bg-marun/5 border border-marun rounded-lg px-3 py-2 cursor-not-allowed">
                </div>
                <div>
                    <label class="block mb-1">Kategori dan Pilih Kamar</label>
                    <input type="hidden" name="kategori_kamar" :value="kategori">
                    <select name="nomor_kamar" x-model="nomorKamar" required
                        @change="kategori = $event.target.options[$event.target.selectedIndex].dataset.kategori || ''"
                        class="w-full bg-krem border border-marun rounded-lg px-3 py-2">
                        <option value="">-- Kategori dan Pilih Kamar --</option>
                        @foreach($kamarTersedia as $km)
                            <option value="{{ $km['nomor'] }}" data-kategori="{{ $km['kategori'] }}">
                                {{ $km['nomor'] }} - {{ $km['kategori'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <p class="text-xs text-marun/80 font-sans">
                    - Pembayaran sewa (Rp 1.300.000/bulan) dapat dilakukan melalui Midtrans di Dashboard Penyewa setelah pengajuan Anda di-ACC Admin.
                </p>
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" @click="openBooking = false" class="px-5 py-1.5 border border-marun rounded-xl">Batal</button>
                    <button type="submit" class="px-6 py-1.5 bg-marun text-krem rounded-xl">Ajukan Booking</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection