@extends('layouts.app')
@section('title', 'Tagihan Pembayaran')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Tagihan Pembayaran',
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
@php
    $statusTagihanAktif = $tagihanAktif->status_pembayaran ?? $tagihanAktif->status ?? 'Belum Lunas';
    $nominalAktif = $tagihanAktif->jumlah ?? $tagihanAktif->nominal ?? 1300000;
@endphp

<div class="max-w-7xl mx-auto px-6 py-4">
    @if(session('success'))
    <div class="mb-4 px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm flex items-center justify-between">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error_msg') || session('error'))
    <div class="mb-4 px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ session('error_msg') ?? session('error') }}
    </div>
    @endif

    <!-- KARTU TAGIHAN UTAMA -->
    <div class="border border-marun rounded-2xl overflow-hidden shadow-sm">
        <!-- Bagian Atas Marun -->
        <div class="bg-marun text-krem p-6 md:p-8 flex flex-wrap items-center justify-between gap-6">
            <div class="flex items-center gap-6">
                <i data-lucide="wallet" class="w-14 h-14 text-krem/90 stroke-[2]"></i>
                <div>
                    <p class="text-2xl md:text-3xl font-normal">
                        Tagihan Sewa Bulan {{ $tagihanAktif->bulan_tagihan ?? $tagihanAktif->bulan ?? now()->translatedFormat('F Y') }}
                    </p>
                    <p class="font-sans font-bold text-3xl md:text-4xl mt-1">
                        Rp. {{ number_format($nominalAktif, 2, ',', '.') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <!-- Kotak Jatuh Tempo -->
                <div class="bg-krem text-marun px-7 py-3.5 rounded-2xl text-center">
                    <span class="block text-sm opacity-80">Jatuh Tempo</span>
                    <span class="block text-lg font-semibold mt-0.5">
                        {{ $tagihanAktif && !empty($tagihanAktif->jatuh_tempo) ? \Carbon\Carbon::parse($tagihanAktif->jatuh_tempo)->translatedFormat('d F Y') : now()->addMonth()->translatedFormat('d F Y') }}
                    </span>
                </div>

                <!-- Tombol Bayar Midtrans jika Belum Lunas / Buat Tagihan Bulan Depan jika sudah Lunas -->
                @if($tagihanAktif && $statusTagihanAktif !== 'Lunas')
                <button type="button"
                    onclick="bayarMidtrans({{ $tagihanAktif->id }})"
                    class="bg-[#2E6F40] hover:opacity-90 text-white px-7 py-4 rounded-2xl text-base font-semibold transition cursor-pointer shadow-md">
                    Bayar Sekarang
                </button>
                @elseif($tagihanAktif)
                <span class="bg-[#8DF58C] text-marun px-6 py-3.5 rounded-2xl text-base font-bold">
                    Lunas
                </span>
                <form action="{{ route('penyewa.tagihan.bulan_depan') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="bg-krem hover:opacity-90 text-marun px-6 py-3.5 rounded-2xl text-base font-semibold transition cursor-pointer shadow-md">
                        + Tagihan Bulan Depan
                    </button>
                </form>
                @endif
            </div>
        </div>

        <!-- Bagian Rincian Tagihan -->
        <div class="px-6 py-4 border-b border-marun flex justify-between items-center text-lg">
            <div>
                <p class="font-medium">Rincian Tagihan</p>
                <p class="opacity-90 mt-0.5">Sewa Kamar</p>
            </div>
            <div class="text-right">
                <p class="opacity-0">.</p>
                <p class="font-medium">: &nbsp;&nbsp;&nbsp; Rp. {{ number_format($nominalAktif, 2, ',', '.') }}</p>
            </div>
        </div>

        <!-- Bagian Total -->
        <div class="px-6 py-4 flex justify-between items-center text-lg font-medium">
            <p>Total</p>
            <p>: &nbsp;&nbsp;&nbsp; Rp. {{ number_format($nominalAktif, 2, ',', '.') }}</p>
        </div>
    </div>

    <!-- BAGIAN BAWAH: RIWAYAT PEMBAYARAN -->
    <div class="mt-8">
        <h3 class="text-xl mb-3">Riwayat Pembayaran</h3>

        <div class="border border-marun rounded-2xl overflow-hidden">
            <table class="w-full text-center border-collapse text-lg">
                <thead>
                    <tr class="border-b border-marun bg-marun/5">
                        <th class="py-3 px-4 border-r border-marun font-normal">Tanggal</th>
                        <th class="py-3 px-4 border-r border-marun font-normal">Metode Pembayaran</th>
                        <th class="py-3 px-4 border-r border-marun font-normal">Jumlah</th>
                        <th class="py-3 px-4 border-r border-marun font-normal">Status Pembayaran</th>
                        <th class="py-3 px-4 font-normal">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-marun">
                    @forelse($riwayatTagihan as $item)
                    @php
                        $statusItem = $item->status_pembayaran ?? $item->status ?? 'Belum Lunas';
                        $nominalItem = $item->jumlah ?? $item->nominal ?? 1300000;
                    @endphp
                    <tr>
                        <td class="py-4 px-4 border-r border-marun">
                            {{ \Carbon\Carbon::parse($item->tanggal_bayar ?? $item->created_at)->translatedFormat('j F Y') }}
                        </td>
                        <td class="py-4 px-4 border-r border-marun">
                            {{ ($item->metode_pembayaran && $item->metode_pembayaran !== '-') ? $item->metode_pembayaran : 'Belum Dibayar' }}
                        </td>
                        <td class="py-4 px-4 border-r border-marun">
                            Rp. {{ number_format($nominalItem, 2, ',', '.') }}
                        </td>
                        <td class="py-4 px-4 border-r border-marun font-medium">
                            <span class="px-3.5 py-1 rounded-full text-sm {{ $statusItem === 'Lunas' ? 'bg-[#8DF58C] text-marun' : 'bg-[#EFE365] text-marun' }}">
                                {{ $statusItem }}
                            </span>
                        </td>
                        <td class="py-4 px-4">
                            @if($statusItem !== 'Lunas')
                            <button type="button"
                                onclick="bayarMidtrans({{ $item->id }})"
                                class="bg-[#2E6F40] hover:opacity-90 text-white px-4 py-1.5 rounded-xl text-sm font-semibold transition cursor-pointer">
                                Bayar
                            </button>
                            @else
                            <span class="text-sm opacity-60">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center opacity-70">Belum ada riwayat tagihan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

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
        body: JSON.stringify({ payment_type: paymentType || 'QRIS / MIDTRANS' })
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
@endsection