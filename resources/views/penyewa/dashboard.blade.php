@extends('layouts.app')

@section('title', 'Dashboard Penyewa')

@php
$userId = session('penyewa_id') ?? session('user_id');
$userEmail = $user->email ?? session('penyewa_email') ?? session('user_email');

// 1. Ambil data user terbaru langsung dari database agar real-time setelah di-ACC Admin
$userDb = null;
if ($userId) {
$userDb = \App\Models\User::find($userId);
} elseif ($userEmail) {
$userDb = \App\Models\User::where('email', $userEmail)->first();
}

if ($userDb) {
$user = $userDb;
$userId = $userDb->id;
$userEmail = $userDb->email;
session([
'penyewa_id' => $userDb->id,
'penyewa_name' => $userDb->name,
'penyewa_email' => $userDb->email,
'penyewa_role' => $userDb->role,
]);
}

$userRole = strtolower(trim($user->role ?? ''));
$isPenyewa = ($userRole === 'penyewa');

// 2. Ambil data booking terakhir berdasarkan email atau nama user
$cekBookingTerakhir = $bookingTerakhir ?? null;
if (!$cekBookingTerakhir && \Illuminate\Support\Facades\Schema::hasTable('bookings')) {
$cekBookingTerakhir = \Illuminate\Support\Facades\DB::table('bookings')
->where(function ($q) use ($userEmail, $user) {
if ($userEmail) $q->orWhere('email', $userEmail);
if (!empty($user->name)) $q->orWhere('nama', $user->name);
})
->orderBy('id', 'desc')
->first();
}

// Tangani aksi pembatalan booking langsung jika diakses via query/route pembatalan
if (request()->has('batalkan_booking') && $cekBookingTerakhir && \Illuminate\Support\Facades\Schema::hasTable('bookings')) {
$statusCek = strtolower(trim((string) ($cekBookingTerakhir->status ?? '')));
if (in_array($statusCek, ['menunggu', 'menunggu verifikasi'], true)) {
\Illuminate\Support\Facades\DB::table('bookings')
->where('id', $cekBookingTerakhir->id)
->update([
'status' => 'Batal',
'updated_at' => now(),
]);
$cekBookingTerakhir = \Illuminate\Support\Facades\DB::table('bookings')
->where('id', $cekBookingTerakhir->id)
->first();
session()->flash('success', 'Pengajuan booking berhasil dibatalkan.');
}
}

$statusBookingTerakhir = strtolower(trim($cekBookingTerakhir->status ?? ''));

// Jika booking sudah di-ACC ('berhasil'), otomatis buka akses penyewa
if (!$isPenyewa && in_array($statusBookingTerakhir, ['berhasil', 'diterima', 'disetujui'], true)) {
$isPenyewa = true;
}

$sedangMenungguAcc = in_array($statusBookingTerakhir, ['menunggu', 'menunggu verifikasi'], true);
$urlBatalBooking = \Illuminate\Support\Facades\Route::has('penyewa.booking.cancel') && !empty($cekBookingTerakhir->id)
? route('penyewa.booking.cancel', $cekBookingTerakhir->id)
: route('penyewa.dashboard', ['batalkan_booking' => 1]);

// 3. Kumpulkan data tagihan langsung dari database
$listTagihan = collect();
if ($isPenyewa && $userId && \Illuminate\Support\Facades\Schema::hasTable('tagihans')) {
$listTagihan = \Illuminate\Support\Facades\DB::table('tagihans')
->where('user_id', $userId)
->orderBy('id', 'desc')
->get();
} elseif (isset($tagihanBelumLunas)) {
$listTagihan = collect($tagihanBelumLunas);
} elseif (isset($tagihanTerbaru) && $tagihanTerbaru) {
$listTagihan = ($tagihanTerbaru instanceof \Illuminate\Support\Collection) ? $tagihanTerbaru : collect([$tagihanTerbaru]);
} elseif (isset($tagihan) && $tagihan) {
$listTagihan = ($tagihan instanceof \Illuminate\Support\Collection) ? $tagihan : collect([$tagihan]);
}

$tagihanAktif = $listTagihan->filter(function ($item) {
$status = $item->status_pembayaran ?? $item->status ?? 'Belum Lunas';
return $status !== 'Lunas';
});

$riwayatPengaduan = $pengaduanTerbaru ?? ($pengaduanSaya ?? ($pengaduans ?? collect()));
$listPengumuman = $pengumuman ?? ($pengumumans ?? collect());
@endphp

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Selamat datang ' . ($user->name ?? session('penyewa_name', session('user_name', 'Penyewa'))),
'homeUrl' => route('penyewa.dashboard'),
'menus' => $isPenyewa
? [
['label' => 'Kembali ke Beranda', 'url' => route('home')],
['label' => 'Form Pengaduan', 'url' => route('pengaduan.cek')],
['label' => 'Riwayat Pengaduan', 'url' => route('pengaduan.cek', ['tab' => 'update'])],
['label' => 'Tagihan Pembayaran', 'url' => route('penyewa.tagihan')],
['label' => 'Pesan & Pengumuman', 'url' => route('penyewa.pesan_pengumuman')],
['label' => 'Keluar / Logout', 'url' => route('logout')],
]
: [
['label' => 'Sewa Kost / Booking', 'url' => route('sewa')],
['label' => 'Kembali ke Beranda', 'url' => route('home')],
['label' => 'Keluar / Logout', 'url' => route('logout')],
]
])
@endsection

@section('content')
<div class="w-full max-w-7xl mx-auto px-4 sm:px-6 py-4">

    @if(session('success'))
    <div class="mb-4 px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm flex items-center justify-between">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="mb-4 px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ session('error') }}
    </div>
    @endif

    @if(!$isPenyewa)
    <!-- TAMPILAN JIKA BELUM BOOKING / MENUNGGU ACC ADMIN -->
    <div class="max-w-2xl mx-auto my-8 sm:my-14 border-2 border-marun rounded-3xl p-6 sm:p-10 text-center shadow-sm bg-krem">
        @if($sedangMenungguAcc)
        <div class="w-16 h-16 rounded-full bg-[#EFE365] border border-marun flex items-center justify-center mx-auto mb-5">
            <i data-lucide="clock" class="w-8 h-8 text-marun"></i>
        </div>
        <h2 class="text-2xl sm:text-3xl font-semibold text-marun">
            Selamat datang {{ $user->name ?? session('penyewa_name', session('user_name')) }}
        </h2>
        <p class="text-base sm:text-lg opacity-85 mt-3 mb-7 leading-relaxed text-marun">
            Pengajuan booking kamar kategori <strong>{{ $cekBookingTerakhir->kategori_kamar ?? $cekBookingTerakhir->nomor_kamar ?? '-' }}</strong> Anda sedang menunggu verifikasi Admin. Layanan penyewa akan terbuka otomatis setelah di-ACC.
        </p>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('sewa') }}" class="bg-marun text-krem px-7 py-2.5 rounded-full text-base sm:text-lg hover:opacity-90 transition">
                Cek Status Booking
            </a>

            @if(!empty($cekBookingTerakhir->id))
            <form action="{{ $urlBatalBooking }}" method="{{ \Illuminate\Support\Facades\Route::has('penyewa.booking.cancel') ? 'POST' : 'GET' }}"
                onsubmit="return confirm('Yakin ingin membatalkan pengajuan booking kamar {{ $cekBookingTerakhir->kategori_kamar ?? $cekBookingTerakhir->nomor_kamar ?? '-' }}?')">
                @if(\Illuminate\Support\Facades\Route::has('penyewa.booking.cancel'))
                @csrf
                @method('PATCH')
                @else
                <input type="hidden" name="batalkan_booking" value="1">
                @endif
                <button type="submit"
                    class="border border-red-800 text-red-900 hover:bg-red-800 hover:text-white px-6 py-2.5 rounded-full text-base sm:text-lg transition cursor-pointer">
                    Batalkan Booking
                </button>
            </form>
            @endif

            <a href="{{ route('home') }}" class="border border-marun text-marun px-7 py-2.5 rounded-full text-base sm:text-lg hover:bg-marun/5 transition">
                Ke Beranda
            </a>
        </div>
        @else
        <div class="w-16 h-16 rounded-full border-2 border-marun flex items-center justify-center mx-auto mb-5">
            <i data-lucide="lock" class="w-8 h-8 text-marun"></i>
        </div>
        <h2 class="text-2xl sm:text-3xl font-semibold text-marun">
            Selamat datang {{ $user->name ?? session('penyewa_name', session('user_name')) }}
        </h2>
        <p class="text-base sm:text-lg opacity-85 mt-3 mb-7 leading-relaxed text-marun">
            Lakukan pembookingan dahulu untuk melanjutkan layanan
        </p>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('sewa') }}" class="bg-marun text-krem px-7 py-2.5 rounded-full text-base sm:text-lg hover:opacity-90 transition inline-flex items-center gap-2">
                <span>Lakukan Pembookingan</span>
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </a>
            <a href="{{ route('home') }}" class="border border-marun text-marun px-7 py-2.5 rounded-full text-base sm:text-lg hover:bg-marun/5 transition">
                Ke Beranda
            </a>
        </div>
        @endif
    </div>
    @else
    <!-- TAMPILAN DASHBOARD PENYEWA AKTIF (SETELAH DI-ACC ADMIN + MIDTRANS) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI (7 Kolom): Statistik + Pengaduan Terbaru + Tagihan Sewa -->
        <div class="lg:col-span-7 space-y-5">

            <!-- 3 Kartu Statistik -->
            <div class="grid grid-cols-3 gap-4">
                <div class="border border-marun rounded-2xl p-4 sm:p-5 bg-krem flex flex-col justify-between min-h-[120px]">
                    <span class="text-xs sm:text-sm text-marun/80">Nomor Kamar</span>
                    <span class="text-2xl sm:text-3xl font-semibold text-marun mt-4">
                        {{ $user->nomor_kamar ?? $nomorKamar ?? ($cekBookingTerakhir->nomor_kamar ?? '-') }}
                    </span>
                </div>

                <div class="border border-marun rounded-2xl p-4 sm:p-5 bg-krem flex flex-col justify-between min-h-[120px]">
                    <span class="text-xs sm:text-sm text-marun/80">Pengaduan</span>
                    <span class="text-2xl sm:text-3xl font-semibold text-marun mt-4">
                        {{ $jumlahPengaduan ?? $riwayatPengaduan->count() }}
                    </span>
                </div>

                <div class="border border-marun rounded-2xl p-4 sm:p-5 bg-krem flex flex-col justify-between min-h-[120px]">
                    <span class="text-xs sm:text-sm text-marun/80">Tagihan Sewa</span>
                    <span class="text-2xl sm:text-3xl font-semibold text-marun mt-4">
                        {{ $tagihanAktif->count() }}
                    </span>
                </div>
            </div>

            <!-- Kartu Pengaduan Terbaru -->
            <div>
                <div class="flex justify-end mb-1">
                    <a href="{{ route('pengaduan.cek', ['tab' => 'update']) }}" class="text-xs text-marun hover:underline">
                        Lihat Riwayat &gt;
                    </a>
                </div>

                <div class="border border-marun rounded-2xl overflow-hidden bg-krem">
                    <div class="px-5 py-3 border-b border-marun flex items-center gap-2 text-marun font-medium">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                        <span>Pengaduan Terbaru</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs sm:text-sm text-center text-marun border-collapse">
                            <thead>
                                <tr class="border-b border-marun bg-marun/5">
                                    <th class="py-2.5 px-3 border-r border-marun font-semibold">No</th>
                                    <th class="py-2.5 px-3 border-r border-marun font-semibold">Tanggal</th>
                                    <th class="py-2.5 px-3 border-r border-marun font-semibold">Pelapor</th>
                                    <th class="py-2.5 px-3 border-r border-marun font-semibold">Kategori</th>
                                    <th class="py-2.5 px-3 border-r border-marun font-semibold">Prioritas</th>
                                    <th class="py-2.5 px-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($riwayatPengaduan->take(5) as $index => $item)
                                <tr class="border-b border-marun last:border-b-0">
                                    <td class="py-2.5 px-3 border-r border-marun">{{ $index + 1 }}</td>
                                    <td class="py-2.5 px-3 border-r border-marun">
                                        {{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y') }}
                                    </td>
                                    <td class="py-2.5 px-3 border-r border-marun">{{ $user->name ?? '-' }}</td>
                                    <td class="py-2.5 px-3 border-r border-marun">{{ $item->kategori ?? $item->deskripsi ?? '-' }}</td>
                                    <td class="py-2.5 px-3 border-r border-marun">{{ $item->prioritas ?? 'Sedang' }}</td>
                                    <td class="py-2.5 px-3 font-semibold">{{ $item->status ?? 'Menunggu' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-marun/60">
                                        Belum ada riwayat pengaduan.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Kartu Tagihan Sewa + Tombol Payment Midtrans -->
            <div>
                <div class="flex justify-end mb-1">
                    <a href="{{ route('penyewa.tagihan') }}" class="text-xs text-marun hover:underline">
                        Lihat Detail Pembayaran &gt;
                    </a>
                </div>

                <div class="border border-marun rounded-2xl overflow-hidden bg-krem">
                    <div class="px-5 py-3 border-b border-marun flex items-center gap-2 text-marun font-medium">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                        <span>Tagihan Sewa</span>
                    </div>

                    <div class="divide-y divide-marun/30">
                        @forelse ($listTagihan as $itemTagihan)
                        <div class="p-5 flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-full border border-marun flex items-center justify-center text-marun shrink-0">
                                    <i data-lucide="calendar" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-marun/80">
                                        Sewa Bulan {{ $itemTagihan->bulan ?? $itemTagihan->bulan_tagihan ?? now()->translatedFormat('F Y') }}
                                    </p>
                                    <p class="text-xl sm:text-2xl font-bold text-marun">
                                        Rp. {{ number_format($itemTagihan->nominal ?? $itemTagihan->jumlah ?? $itemTagihan->total ?? 0, 2, ',', '.') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="bg-marun text-krem px-4 py-2 rounded-xl text-center leading-tight">
                                    <span class="block text-[10px] opacity-85">Jatuh Tempo</span>
                                    <span class="block text-xs font-semibold mt-0.5">
                                        {{ \Carbon\Carbon::parse($itemTagihan->jatuh_tempo ?? now()->addDays(3))->translatedFormat('d F Y') }}
                                    </span>
                                </div>

                                @if(($itemTagihan->status_pembayaran ?? $itemTagihan->status ?? 'Belum Lunas') !== 'Lunas')
                                <button type="button"
                                    onclick="bayarMidtrans({{ $itemTagihan->id }})"
                                    class="bg-[#2E6F40] hover:opacity-90 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition cursor-pointer shadow-xs">
                                    Bayar Sekarang
                                </button>
                                @else
                                <span class="bg-[#2E6F40]/15 text-[#2E6F40] border border-[#2E6F40] px-4 py-2 rounded-xl text-xs font-semibold">
                                    Lunas
                                </span>
                                @endif
                            </div>
                        </div>
                        @empty
                        <div class="p-6 text-center text-sm text-marun/70">
                            Tidak ada tagihan aktif saat ini. Semua tagihan sudah lunas.
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        <!-- KOLOM KANAN (5 Kolom): Pengumuman -->
        <div class="lg:col-span-5">
            <div class="border border-marun rounded-2xl overflow-hidden bg-krem">
                <div class="bg-marun text-krem py-3.5 px-5 flex items-center justify-center gap-2.5 text-xl font-normal">
                    <i data-lucide="megaphone" class="w-5 h-5"></i>
                    <span>Pengumuman</span>
                </div>

                <div class="divide-y divide-marun/30">
                    @forelse ($listPengumuman as $info)
                    <div class="p-5 flex items-start gap-4">
                        <div class="w-12 h-12 rounded-full border border-marun flex items-center justify-center text-marun shrink-0 mt-0.5">
                            <i data-lucide="{{ ($info->ikon ?? '') === 'calendar' ? 'calendar' : 'megaphone' }}" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-marun">{{ $info->judul }}</h3>
                            <p class="text-xs sm:text-sm text-marun/85 mt-0.5">{{ $info->isi }}</p>
                        </div>
                    </div>
                    @empty
                    <div class="p-5 flex items-start gap-4">
                        <div class="w-12 h-12 rounded-full border border-marun flex items-center justify-center text-marun shrink-0">
                            <i data-lucide="megaphone" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-marun">Peraturan Kost</h3>
                            <p class="text-xs sm:text-sm text-marun/85 mt-0.5">Mohon untuk menjaga kebersihan setiap kamar</p>
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>
    @endif
</div>

@if($isPenyewa)
<!-- Script Midtrans Snap -->
<script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ config('services.midtrans.client_key') }}"></script>

<script>
    async function selesaikanPembayaran(tagihanId, paymentType) {
        await fetch(`/penyewa/tagihan/${tagihanId}/midtrans-success`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                payment_type: paymentType || 'QRIS / MIDTRANS'
            })
        });
        alert('Pembayaran berhasil! Status tagihan otomatis menjadi Lunas.');
        window.location.reload();
    }

    async function bayarMidtrans(tagihanId) {
        try {
            const res = await fetch(`/penyewa/tagihan/${tagihanId}/midtrans-token`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            const data = await res.json();
            if (!res.ok || !data.snap_token) {
                alert(data.message || 'Gagal memulai pembayaran Midtrans.');
                return;
            }

            window.snap.pay(data.snap_token, {
                onSuccess: async function(result) {
                    await selesaikanPembayaran(tagihanId, result.payment_type);
                },
                onPending: async function(result) {
                    // Otomatis Lunas saat QRIS / VA muncul dan diklik Check status / ditutup
                    await selesaikanPembayaran(tagihanId, result.payment_type);
                },
                onError: function() {
                    alert('Pembayaran gagal, silakan coba lagi.');
                }
            });
        } catch (err) {
            alert('Terjadi kesalahan koneksi ke Midtrans.');
        }
    }
</script>
@endif
@endsection