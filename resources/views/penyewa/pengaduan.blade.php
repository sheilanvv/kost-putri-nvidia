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
@php
    $idPenyewaLogin = session('penyewa_id') ?? session('user_id');
    $penyewaAktif = $user ?? ($idPenyewaLogin ? \Illuminate\Support\Facades\DB::table('users')->where('id', $idPenyewaLogin)->first() : null);

    $namaPelaporLogin = $penyewaAktif->name
        ?? $penyewaAktif->nama
        ?? session('penyewa_name')
        ?? session('user_name')
        ?? 'Penyewa';

    $nomorKamarLogin = $penyewaAktif->nomor_kamar
        ?? session('penyewa_kamar')
        ?? '-';

    $listKategoriKerusakan = !empty($kategoriKerusakan) ? $kategoriKerusakan : [
        ['nama' => 'Listrik & Lampu', 'prioritas_default' => 'Tinggi', 'keterangan' => 'Mati lampu, saklar, stopkontak, atau MCB'],
        ['nama' => 'Air & Sanitasi', 'prioritas_default' => 'Tinggi', 'keterangan' => 'Kran bocor, air mati/kecil, saluran air, WC/shower'],
        ['nama' => 'Furniture & Kamar', 'prioritas_default' => 'Sedang', 'keterangan' => 'Pintu/kunci, lemari, ranjang, meja, jendela'],
        ['nama' => 'AC / Kipas / Elektronik', 'prioritas_default' => 'Sedang', 'keterangan' => 'Pendingin ruangan atau perangkat elektronik'],
        ['nama' => 'Kebersihan & Lingkungan', 'prioritas_default' => 'Rendah', 'keterangan' => 'Kebersihan area bersama atau lingkungan kost'],
    ];

    $petaPrioritasKategori = [];
    foreach ($listKategoriKerusakan as $kat) {
        $namaKat = trim((string) ($kat['nama'] ?? ''));
        if ($namaKat !== '') {
            $petaPrioritasKategori[$namaKat] = $kat['prioritas_default'] ?? 'Sedang';
        }
    }
    $petaPrioritasKategori['Lainnya'] = 'Sedang';

    $kategoriTerpilihAwal = old('kategori', array_key_first($petaPrioritasKategori) ?? 'Lainnya');
    $prioritasAwal = $petaPrioritasKategori[$kategoriTerpilihAwal] ?? 'Sedang';
@endphp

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

            <form action="{{ route('pengaduan.store') }}" method="POST" enctype="multipart/form-data"
                x-data="{
                    petaPrioritas: @js($petaPrioritasKategori),
                    kategori: @js($kategoriTerpilihAwal),
                    prioritas: @js($prioritasAwal),
                    labelPrioritas(nilai) {
                        if (nilai === 'Tinggi') return 'Tinggi (Darurat / Segera)';
                        if (nilai === 'Rendah') return 'Rendah (Tidak Mendesak)';
                        return 'Sedang (Perlu Penanganan)';
                    },
                    sinkronPrioritas() {
                        this.prioritas = this.petaPrioritas[this.kategori] ?? 'Sedang';
                    }
                }"
                class="p-6 sm:p-8 space-y-5 text-marun">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Nama Pelapor</label>
                        <input type="text"
                            name="pelapor"
                            value="{{ $namaPelaporLogin }}"
                            readonly
                            aria-readonly="true"
                            class="w-full px-4 py-2.5 rounded-xl border border-marun/50 bg-marun/10 text-marun/80 text-sm cursor-not-allowed select-none focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Nomor Kamar</label>
                        <input type="text"
                            name="nomor_kamar"
                            value="{{ $nomorKamarLogin }}"
                            readonly
                            aria-readonly="true"
                            class="w-full px-4 py-2.5 rounded-xl border border-marun/50 bg-marun/10 text-marun/80 text-sm cursor-not-allowed select-none focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Kategori Kerusakan</label>
                        <select name="kategori" x-model="kategori" @change="sinkronPrioritas()" required
                            class="w-full px-4 py-2.5 rounded-xl border border-marun bg-krem text-marun text-sm focus:outline-none">
                            @foreach($listKategoriKerusakan as $kat)
                                @php
                                    $namaKat = $kat['nama'] ?? '-';
                                    $ketKat = trim((string) ($kat['keterangan'] ?? ''));
                                @endphp
                                <option value="{{ $namaKat }}">
                                    {{ $namaKat }}{{ $ketKat !== '' ? ' (' . $ketKat . ')' : '' }}
                                </option>
                            @endforeach
                            <option value="Lainnya">Lainnya</option>
                        </select>

                        <div x-show="kategori === 'Lainnya'" x-cloak class="mt-3">
                            <label class="block text-xs font-medium mb-1">Sebutkan Kategori Kerusakan Lainnya</label>
                            <input type="text"
                                name="kategori_lainnya"
                                value="{{ old('kategori_lainnya') }}"
                                :required="kategori === 'Lainnya'"
                                placeholder="Contoh: Kunci pintu lemari macet atau atap rembes"
                                class="w-full px-4 py-2 rounded-xl border border-marun bg-krem text-marun text-sm focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1.5">Tingkat Prioritas</label>
                        <input type="hidden" name="prioritas" :value="prioritas">
                        <input type="text"
                            :value="labelPrioritas(prioritas)"
                            readonly
                            aria-readonly="true"
                            class="w-full px-4 py-2.5 rounded-xl border border-marun/50 bg-marun/10 text-marun/85 text-sm font-medium cursor-not-allowed select-none focus:outline-none">
                        <p class="text-xs text-marun/70 mt-1.5">
                            Ditentukan otomatis berdasarkan kategori kerusakan dan tidak dapat diubah manual.
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Deskripsi Keluhan</label>
                    <textarea name="deskripsi" rows="4" required placeholder="Jelaskan detail kerusakan atau keluhan yang dialami..."
                        class="w-full px-4 py-3 rounded-xl border border-marun bg-krem text-marun text-sm focus:outline-none">{{ old('deskripsi') }}</textarea>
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
                            <th class="py-3 px-4 border-r border-marun font-semibold">Status</th>
                            <th class="py-3 px-4 border-r border-marun font-semibold">Catatan Petugas</th>
                            <th class="py-3 px-4 font-semibold">Bukti Perbaikan</th>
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
                            <td class="py-3.5 px-4 border-r border-marun/40">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ in_array(strtolower($st), ['selesai', 'ditangani']) ? 'bg-[#8DF58C] text-marun' : 'bg-[#EFE365] text-marun' }}">
                                    {{ $st }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 border-r border-marun/40 text-left">
                                {{ !empty($item->tanggapan_petugas) ? $item->tanggapan_petugas : (!empty($item->tanggapan) ? $item->tanggapan : '-') }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if(!empty($item->bukti_perbaikan))
                                    <a href="{{ asset('storage/' . $item->bukti_perbaikan) }}" target="_blank" class="inline-block group">
                                        <img src="{{ asset('storage/' . $item->bukti_perbaikan) }}"
                                             alt="Bukti Perbaikan"
                                             class="w-16 h-16 object-cover rounded-xl border border-marun/40 mx-auto group-hover:opacity-80 transition">
                                        <span class="block text-[11px] underline mt-1">Lihat Foto</span>
                                    </a>
                                @else
                                    <span class="text-marun/50 text-xs">Belum ada</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-marun/60">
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