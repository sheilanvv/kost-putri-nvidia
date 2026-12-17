@extends('layouts.app')
@section('title', 'Sewa Kost')

@section('navbar')
@include('components.navbar-public')
@endsection

@section('content')
@php
    $emailLogin = session('penyewa_email') ?? session('user_email');
    $emailCek = $emailLogin ?? session('last_booking_email');
    $idLogin = session('penyewa_id') ?? session('user_id');

    $cekBooking = $bookingUser ?? null;
    if (!$cekBooking && $emailCek && \Illuminate\Support\Facades\Schema::hasTable('bookings')) {
        $cekBooking = \Illuminate\Support\Facades\DB::table('bookings')
            ->where('email', $emailCek)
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

    // Daftar lengkap 13 kamar (Kamar 1-6 Bawah, Kamar 7-13 Atas) dengan status tersedia / tidak tersedia
    $daftarKamar = collect([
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
    ])->map(function ($item) use ($kamarTerpakai) {
        $tersedia = !in_array(strtolower($item['nomor']), $kamarTerpakai, true);
        $item['tersedia'] = $tersedia;
        $item['keterangan'] = $tersedia ? 'Tersedia' : 'Tidak tersedia';
        return $item;
    })->values()->toArray();

    $fasilitasSewa = !empty($fasilitasAktif) ? $fasilitasAktif : [
        ['nama' => 'AC', 'ikon' => 'air-vent'],
        ['nama' => 'Dapur Bersama', 'ikon' => 'utensils'],
        ['nama' => 'Kasur', 'ikon' => 'bed-single'],
        ['nama' => 'Kamar Mandi dalam', 'ikon' => 'bath'],
        ['nama' => 'Lemari', 'ikon' => 'door-closed'],
        ['nama' => 'Listrik Per Kamar', 'ikon' => 'zap'],
        ['nama' => 'Meja', 'ikon' => 'table'],
        ['nama' => 'Wifi', 'ikon' => 'wifi'],
        ['nama' => 'Cermin', 'ikon' => 'flip-horizontal-2'],
    ];
@endphp

<div class="max-w-7xl mx-auto px-3 sm:px-6 py-6 sm:py-8" x-data="{
    activeSlide: 0,
    slides: [
        'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=800&q=80'
    ],
    openKategori: false,
    kategori: '{{ old('kategori_kamar', '') }}',
    nomorKamar: '{{ old('nomor_kamar', '') }}',
    labelPilihan: '{{ old('nomor_kamar') ? old('nomor_kamar') . (old('kategori_kamar') ? ' (' . old('kategori_kamar') . ')' : '') : 'Kategori dan Pilih Kamar' }}',
    isLoggedIn: {{ $idLogin ? 'true' : 'false' }},
    openBooking: {{ ($errors->any() || request('booking')) ? 'true' : 'false' }}
}">
    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-yellow-100 text-yellow-900 border border-yellow-400 text-base sm:text-lg font-sans">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="mb-6 p-4 rounded-xl bg-red-100 text-red-900 border border-red-400 text-sm sm:text-base font-sans">
        {{ $errors->first() }}
    </div>
    @endif

    @if(session('info'))
    <div class="mb-6 p-4 rounded-xl bg-blue-100 text-blue-900 border border-blue-400 text-base sm:text-lg font-sans">
        {{ session('info') }}
    </div>
    @endif

    @if($cekBooking)
        @if($bookingMenungguVerifikasi)
        <div class="mb-8 p-4 sm:p-5 rounded-2xl bg-[#EFE365]/60 border-2 border-marun text-marun flex items-start sm:items-center gap-3 sm:gap-4">
            <i data-lucide="clock" class="w-7 h-7 sm:w-8 sm:h-8 shrink-0 mt-0.5 sm:mt-0"></i>
            <div>
                <p class="text-lg sm:text-xl font-bold">Status Booking: Menunggu Verifikasi Admin</p>
                <p class="text-sm sm:text-base">Pengajuan booking kamar <strong>{{ $cekBooking->nomor_kamar ?? $cekBooking->kategori_kamar ?? '' }}</strong> atas nama <strong>{{ $cekBooking->nama ?? session('penyewa_name') ?? '-' }}</strong> sedang diperiksa oleh Admin.</p>
            </div>
        </div>
        @elseif($bookingBerhasil)
        <div class="mb-8 p-5 sm:p-6 rounded-2xl bg-marun text-krem shadow-lg border-2 border-marun flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <p class="text-xl sm:text-2xl font-semibold">Selamat! Booking Anda Telah Di-ACC Admin</p>
                <p class="text-sm sm:text-base opacity-90 mt-1">
                    Halo <strong>{{ $cekBooking->nama ?? session('penyewa_name') ?? '-' }}</strong>{{ $userPenyewaData && $userPenyewaData->nomor_kamar ? ' (' . $userPenyewaData->nomor_kamar . ')' : '' }}, pengajuan sewa kamar Anda telah disetujui. Silakan masuk ke Dashboard Penyewa untuk menyelesaikan pembayaran via Midtrans.
                </p>
            </div>
            <a href="{{ route('penyewa.dashboard') }}" class="w-full md:w-auto text-center bg-krem text-marun px-6 py-2.5 rounded-xl font-semibold text-base hover:opacity-90 transition shrink-0">
                Masuk ke Dashboard &rarr;
            </a>
        </div>
        @elseif($bookingGagal)
        <div class="mb-8 p-5 sm:p-6 rounded-2xl bg-[#E52B2B] text-white shadow-md border-2 border-marun flex items-start sm:items-center gap-3 sm:gap-4">
            <i data-lucide="x-circle" class="w-8 h-8 sm:w-10 sm:h-10 shrink-0 mt-0.5 sm:mt-0"></i>
            <div>
                <p class="text-xl sm:text-2xl font-bold">Maaf, Pengajuan Booking Anda Ditolak</p>
                <p class="text-sm sm:text-base opacity-95 mt-1">Pengajuan penyewaan kamar atas nama <strong>{{ $cekBooking->nama ?? session('penyewa_name') ?? '-' }}</strong> ({{ $cekBooking->email }}) ditolak oleh Admin. Silakan hubungi kontak kost (085702372226) atau ajukan ulang booking.</p>
            </div>
        </div>
        @endif
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 lg:gap-10 items-start">
        <!-- Kiri: Slider Gambar Kamar -->
        <div class="lg:col-span-5 flex flex-col items-center">
            <img :src="slides[activeSlide]" alt="Interior Kamar" class="w-full h-64 sm:h-80 lg:h-96 object-cover rounded-2xl shadow-sm">
            <!-- 5 Indikator Bulat -->
            <div class="flex items-center gap-3 sm:gap-4 mt-4 sm:mt-5">
                <template x-for="(slide, index) in slides" :key="index">
                    <button type="button" @click="activeSlide = index"
                        :class="activeSlide === index ? 'bg-marun' : 'bg-transparent'"
                        class="w-5 h-5 sm:w-6 sm:h-6 rounded-full border-2 border-marun transition"></button>
                </template>
            </div>
        </div>

        <!-- Kanan: Kotak Harga, Kategori & Pilih Kamar, Booking & Fasilitas -->
        <div class="lg:col-span-7 border-2 border-marun rounded-2xl p-4 sm:p-6 lg:p-8">
            <!-- Baris Sejajar: Harga (Kiri) + Kategori/Pilih Kamar & Tombol Booking (Kanan) -->
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 border-b border-marun pb-5">
                <!-- Kiri: Harga -->
                <div class="shrink-0">
                    <p class="text-2xl sm:text-3xl font-sans font-bold text-marun whitespace-nowrap">
                        Rp. 1.300.000.00<span class="font-serif font-normal text-lg sm:text-2xl">/bulan</span>
                    </p>
                </div>

                <!-- Kanan: Kategori dan Pilih Kamar & Booking -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <!-- Dropdown Kategori dan Pilih Kamar -->
                    <div class="relative w-full sm:w-auto">
                        <button type="button" @click="openKategori = !openKategori"
                            {{ $bookingMenungguVerifikasi ? 'disabled' : '' }}
                            class="w-full sm:w-auto border border-marun rounded-xl px-4 py-2.5 text-base sm:text-lg flex items-center gap-3 justify-between whitespace-nowrap {{ $bookingMenungguVerifikasi ? 'opacity-50 cursor-not-allowed' : 'hover:bg-marun/5' }}">
                            <span x-text="labelPilihan" class="truncate max-w-[210px] sm:max-w-[220px]"></span>
                            <span class="text-xs shrink-0" x-text="openKategori ? '▼' : '▶'"></span>
                        </button>

                        <div x-show="openKategori" @click.away="openKategori = false" style="display: none;"
                            class="absolute left-0 xl:left-auto xl:right-0 mt-1 w-full sm:min-w-[310px] max-h-80 overflow-y-auto bg-krem border border-marun rounded-xl shadow-lg z-20 font-sans">

                            <!-- Grup Kamar Bawah (Kamar 1 - 6) -->
                            <div class="px-4 py-1.5 bg-marun/10 text-xs font-bold uppercase tracking-wider text-marun border-b border-marun/30">
                                Kamar Bawah (Kamar 1 – 6)
                            </div>
                            @foreach($daftarKamar as $km)
                                @if($km['kategori'] === 'Kamar bawah')
                                    @if($km['tersedia'])
                                        <button type="button"
                                            @click="kategori = '{{ $km['kategori'] }}'; nomorKamar = '{{ $km['nomor'] }}'; labelPilihan = '{{ $km['nomor'] }} ({{ $km['kategori'] }})'; openKategori = false"
                                            class="w-full text-left px-4 py-2.5 text-sm sm:text-base border-b border-marun/20 hover:bg-marun hover:text-krem transition flex justify-between items-center cursor-pointer">
                                            <span class="font-medium">{{ $km['nomor'] }} <span class="text-xs opacity-75">({{ $km['kategori'] }})</span></span>
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">Tersedia</span>
                                        </button>
                                    @else
                                        <div aria-disabled="true"
                                            class="w-full text-left px-4 py-2.5 text-sm sm:text-base border-b border-gray-300 bg-gray-200/90 text-gray-400 cursor-not-allowed select-none flex justify-between items-center">
                                            <span>{{ $km['nomor'] }} <span class="text-xs">({{ $km['kategori'] }})</span></span>
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-300 text-gray-500 font-medium">Tidak tersedia</span>
                                        </div>
                                    @endif
                                @endif
                            @endforeach

                            <!-- Grup Kamar Atas (Kamar 7 - 13) -->
                            <div class="px-4 py-1.5 bg-marun/10 text-xs font-bold uppercase tracking-wider text-marun border-b border-marun/30">
                                Kamar Atas (Kamar 7 – 13)
                            </div>
                            @foreach($daftarKamar as $km)
                                @if($km['kategori'] === 'Kamar atas')
                                    @if($km['tersedia'])
                                        <button type="button"
                                            @click="kategori = '{{ $km['kategori'] }}'; nomorKamar = '{{ $km['nomor'] }}'; labelPilihan = '{{ $km['nomor'] }} ({{ $km['kategori'] }})'; openKategori = false"
                                            class="w-full text-left px-4 py-2.5 text-sm sm:text-base border-b border-marun/20 hover:bg-marun hover:text-krem transition flex justify-between items-center cursor-pointer">
                                            <span class="font-medium">{{ $km['nomor'] }} <span class="text-xs opacity-75">({{ $km['kategori'] }})</span></span>
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">Tersedia</span>
                                        </button>
                                    @else
                                        <div aria-disabled="true"
                                            class="w-full text-left px-4 py-2.5 text-sm sm:text-base border-b border-gray-300 bg-gray-200/90 text-gray-400 cursor-not-allowed select-none flex justify-between items-center">
                                            <span>{{ $km['nomor'] }} <span class="text-xs">({{ $km['kategori'] }})</span></span>
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-300 text-gray-500 font-medium">Tidak tersedia</span>
                                        </div>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <!-- Tombol BOOKING / MENUNGGU VERIFIKASI -->
                    @if($bookingMenungguVerifikasi)
                    <button type="button" disabled
                        class="w-full sm:w-auto bg-[#EFE365] text-marun border border-marun px-5 py-2.5 rounded-xl text-base sm:text-lg font-sans font-bold tracking-wide cursor-not-allowed whitespace-nowrap">
                        MENUNGGU VERIFIKASI
                    </button>
                    @else
                    <button type="button"
                        @click="
                            if (!nomorKamar) return;
                            openBooking = true;
                        "
                        :disabled="!nomorKamar"
                        :class="!nomorKamar
                            ? 'opacity-40 cursor-not-allowed border-marun/60' 
                            : 'hover:bg-marun hover:text-krem cursor-pointer'"
                        class="w-full sm:w-auto border border-marun rounded-xl px-6 py-2.5 text-lg sm:text-xl font-sans font-bold tracking-wide transition whitespace-nowrap">
                        BOOKING
                    </button>
                    @endif
                </div>
            </div>

            <!-- Keterangan -->
            <div class="mt-3">
                @if($bookingMenungguVerifikasi)
                <div class="p-3.5 rounded-xl border border-marun bg-marun/5 text-sm text-marun font-sans">
                    Pengajuan sewa kamar Anda sudah masuk dan sedang <strong>Menunggu Verifikasi Admin</strong>. Setelah di-ACC, Anda dapat membuka Dashboard Penyewa untuk melakukan pembayaran via Midtrans.
                </div>
                @else
                <p x-show="!nomorKamar" class="text-sm text-marun/80 font-sans">
                    - Silakan pilih <strong>Kategori dan Pilih Kamar</strong> terlebih dahulu (Kamar 1–6: Bawah, Kamar 7–13: Atas).
                </p>
                @endif
            </div>

            <!-- Fasilitas -->
            <div class="mt-6 sm:mt-8">
                <h3 class="text-xl sm:text-2xl mb-4 font-semibold">Fasilitas :</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 sm:gap-y-4 gap-x-6 text-base sm:text-lg">
                    @forelse($fasilitasSewa as $f)
                        @php
                            $namaFasilitas = is_array($f) ? ($f['nama'] ?? '-') : ($f->nama ?? '-');
                            $ikonFasilitas = is_array($f) ? ($f['ikon'] ?? 'sparkles') : ($f->ikon ?? 'sparkles');
                        @endphp
                        <div class="flex items-center gap-3">
                            <i data-lucide="{{ $ikonFasilitas }}" class="w-5 h-5 shrink-0"></i>
                            <span>{{ $namaFasilitas }}</span>
                        </div>
                    @empty
                        <p class="col-span-full text-sm text-marun/70">Belum ada fasilitas aktif yang ditampilkan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form Pengajuan Booking (Pembayaran via Midtrans setelah di-ACC Admin) -->
    <div x-show="openBooking" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
            <h3 class="text-2xl sm:text-3xl font-semibold mb-4">Formulir Pengajuan Sewa</h3>
            <form action="{{ route('booking.store') }}" method="POST" class="space-y-4 text-base sm:text-lg">
                @csrf
                <div>
                    <label class="block mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" value="{{ old('nama', session('penyewa_name') ?? session('user_name')) }}" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block mb-1">Nomor Telepon (WhatsApp)</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $emailLogin ?? session('last_booking_email')) }}" required class="w-full bg-transparent border border-marun rounded-lg px-3 py-2">
                </div>
                <div class="relative" x-data="{ openModalKamar: false }">
                    <label class="block mb-1">Kategori dan Pilih Kamar</label>
                    <input type="hidden" name="kategori_kamar" :value="kategori">
                    <input type="hidden" name="nomor_kamar" :value="nomorKamar" required>

                    <button type="button" @click="openModalKamar = !openModalKamar"
                        class="w-full bg-krem border border-marun rounded-lg px-3 py-2 text-left flex items-center justify-between gap-2">
                        <span class="truncate" x-text="nomorKamar ? (nomorKamar + (kategori ? ' - ' + kategori : '') + ' (Tersedia)') : '-- Kategori dan Pilih Kamar --'"></span>
                        <span class="text-xs shrink-0">▼</span>
                    </button>

                    <div x-show="openModalKamar" @click.away="openModalKamar = false" style="display: none;"
                        class="absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-krem border border-marun rounded-xl shadow-lg z-30 font-sans text-sm sm:text-base">
                        @foreach($daftarKamar as $km)
                            @if($km['tersedia'])
                                <button type="button"
                                    @click="nomorKamar = '{{ $km['nomor'] }}'; kategori = '{{ $km['kategori'] }}'; labelPilihan = '{{ $km['nomor'] }} ({{ $km['kategori'] }})'; openModalKamar = false"
                                    class="w-full text-left px-3.5 py-2 border-b border-marun/20 hover:bg-marun hover:text-krem transition flex justify-between items-center cursor-pointer">
                                    <span>{{ $km['nomor'] }} - {{ $km['kategori'] }}</span>
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">Tersedia</span>
                                </button>
                            @else
                                <div aria-disabled="true"
                                    class="w-full text-left px-3.5 py-2 border-b border-gray-300 bg-gray-200 text-gray-400 cursor-not-allowed select-none flex justify-between items-center">
                                    <span>{{ $km['nomor'] }} - {{ $km['kategori'] }}</span>
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-gray-300 text-gray-500 font-medium">Tidak tersedia</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                <p class="text-xs text-marun/80 font-sans">
                    - Pembayaran sewa (Rp 1.300.000/bulan) dapat dilakukan melalui Midtrans di Dashboard Penyewa setelah pengajuan Anda di-ACC Admin.
                </p>
                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-4">
                    <button type="button" @click="openBooking = false" class="w-full sm:w-auto px-5 py-2 border border-marun rounded-xl">Batal</button>
                    <button type="submit" class="w-full sm:w-auto px-6 py-2 bg-marun text-krem rounded-xl">Ajukan Booking</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection