@extends('layouts.app')
@section('title', 'Kelola Data Kost')

@section('navbar')
@include('components.navbar-dashboard', [
'title' => 'Kelola Data Kost',
'homeUrl' => route('admin.dashboard'),
'menus' => [
['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')],
['label' => 'Data Pengguna', 'url' => route('admin.pengguna')],
['label' => 'Kelola Data Kost', 'url' => route('admin.kelola_kost')],
['label' => 'Data Pengaduan', 'url' => route('admin.pengaduan')],
['label' => 'Data Transaksi', 'url' => route('admin.transaksi')],
['label' => 'Verifikasi Booking', 'url' => route('admin.booking')],
['label' => 'Pengumuman & Pesan', 'url' => route('admin.pengumuman')],
['label' => 'Keluar / Logout', 'url' => route('admin.logout')],
]
])
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 space-y-6 text-marun" x-data="{
    tab: 'kamar',
    editFasilitas: null,
    editKategori: null,
    editKamar: null
}">

    @if(session('success'))
    <div class="px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ $errors->first() }}
    </div>
    @endif

    <!-- Navigasi Tab -->
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="tab = 'kamar'"
            :class="tab === 'kamar' ? 'bg-marun text-krem' : 'border border-marun text-marun bg-transparent'"
            class="px-5 py-2.5 rounded-full text-sm font-medium transition cursor-pointer">
            Informasi &amp; Ketersediaan Kamar
        </button>
        <button type="button" @click="tab = 'fasilitas'"
            :class="tab === 'fasilitas' ? 'bg-marun text-krem' : 'border border-marun text-marun bg-transparent'"
            class="px-5 py-2.5 rounded-full text-sm font-medium transition cursor-pointer">
            Kelola Fasilitas Kost
        </button>
        <button type="button" @click="tab = 'kategori'"
            :class="tab === 'kategori' ? 'bg-marun text-krem' : 'border border-marun text-marun bg-transparent'"
            class="px-5 py-2.5 rounded-full text-sm font-medium transition cursor-pointer">
            Kelola Kategori Kerusakan
        </button>
    </div>

    <!-- 1. INFORMASI & KETERSEDIAAN KAMAR KOST -->
    <div x-show="tab === 'kamar'" class="space-y-4">
        <div class="border border-marun rounded-2xl overflow-hidden bg-krem">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-marun border-collapse">
                    <thead>
                        <tr class="border-b border-marun bg-marun/[0.04]">
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold whitespace-nowrap">Nomor Kamar</th>
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold whitespace-nowrap">Tipe / Zona</th>
                            <th class="py-3 px-4 border-r border-marun text-right font-semibold whitespace-nowrap">Harga Sewa / Bulan</th>
                            <th class="py-3 px-4 border-r border-marun text-center font-semibold whitespace-nowrap">Ketersediaan</th>
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold">Catatan</th>
                            <th class="py-3 px-4 text-center font-semibold whitespace-nowrap w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kamarList as $room)
                        @php
                        $badgeKamar = match($room['status_efektif']) {
                        'Terisi' => 'bg-red-800 text-white',
                        'Perbaikan' => 'bg-[#EFE365] text-marun',
                        'Nonaktif' => 'bg-gray-300 text-marun',
                        default => 'bg-[#8DF58C] text-marun',
                        };
                        @endphp
                        <tr class="border-b border-marun last:border-b-0 hover:bg-marun/[0.02] transition">
                            <td class="py-3 px-4 border-r border-marun font-medium whitespace-nowrap">{{ $room['nomor_kamar'] }}</td>
                            <td class="py-3 px-4 border-r border-marun whitespace-nowrap">{{ $room['tipe_kamar'] }}</td>
                            <td class="py-3 px-4 border-r border-marun text-right whitespace-nowrap">Rp {{ number_format((int) $room['harga_sewa'], 0, ',', '.') }}</td>
                            <td class="py-3 px-4 border-r border-marun text-center whitespace-nowrap">
                                <span class="px-3.5 py-1 rounded-full text-xs font-medium inline-block {{ $badgeKamar }}">
                                    {{ $room['keterangan_status'] }}
                                </span>
                            </td>
                            <td class="py-3 px-4 border-r border-marun">{{ $room['catatan'] ?: '-' }}</td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <button type="button"
                                    @click="editKamar = @js($room)"
                                    class="border border-marun text-marun hover:bg-marun hover:text-krem text-xs font-medium px-3.5 py-1.5 rounded-full transition cursor-pointer">
                                    Atur
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. KELOLA FASILITAS KOST -->
    <div x-show="tab === 'fasilitas'" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start" style="display: none;">
        <div class="xl:col-span-4 border border-marun rounded-2xl p-5 bg-krem">
            <h3 class="text-lg font-semibold mb-4">Tambah Fasilitas Kost</h3>
            <form action="{{ route('admin.fasilitas.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block mb-1 font-medium">Nama Fasilitas</label>
                    <input type="text" name="nama" required placeholder="Contoh: AC / Kulkas Bersama"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Kategori Fasilitas</label>
                    <select name="kategori" class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                        <option value="Dalam Kamar">Dalam Kamar</option>
                        <option value="Umum">Umum</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1 font-medium">Keterangan</label>
                    <input type="text" name="keterangan" placeholder="Opsional"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <label class="flex items-center gap-2 pt-1 cursor-pointer">
                    <input type="checkbox" name="aktif" value="1" checked class="rounded border-marun">
                    <span>Fasilitas Aktif</span>
                </label>
                <button type="submit" class="w-full bg-marun text-krem py-2.5 rounded-xl font-medium hover:opacity-90 cursor-pointer">
                    Simpan Fasilitas
                </button>
            </form>
        </div>

        <div class="xl:col-span-8 border border-marun rounded-2xl overflow-hidden bg-krem">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-marun border-collapse">
                    <thead>
                        <tr class="border-b border-marun bg-marun/[0.04]">
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold whitespace-nowrap">Fasilitas</th>
                            <th class="py-3 px-4 border-r border-marun text-center font-semibold whitespace-nowrap">Kategori</th>
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold min-w-[180px]">Keterangan</th>
                            <th class="py-3 px-4 border-r border-marun text-center font-semibold whitespace-nowrap">Status</th>
                            <th class="py-3 px-4 text-center font-semibold whitespace-nowrap w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fasilitasList as $f)
                        <tr class="border-b border-marun last:border-b-0 hover:bg-marun/[0.02] transition">
                            <td class="py-3 px-4 border-r border-marun font-medium whitespace-nowrap">{{ $f['nama'] }}</td>
                            <td class="py-3 px-4 border-r border-marun text-center whitespace-nowrap">{{ $f['kategori'] }}</td>
                            <td class="py-3 px-4 border-r border-marun">{{ $f['keterangan'] ?: '-' }}</td>
                            <td class="py-3 px-4 border-r border-marun text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-medium inline-block {{ !empty($f['aktif']) ? 'bg-[#8DF58C] text-marun' : 'bg-gray-200 text-marun' }}">
                                    {{ !empty($f['aktif']) ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" @click="editFasilitas = @js($f)"
                                        class="border border-marun text-marun hover:bg-marun hover:text-krem text-xs px-3 py-1 rounded-full cursor-pointer">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.fasilitas.destroy', $f['id']) }}" method="POST"
                                        onsubmit="return confirm('Hapus fasilitas {{ $f['nama'] }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-red-700 text-white text-xs px-3 py-1 rounded-full cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-marun/70">Belum ada data fasilitas.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. KELOLA KATEGORI KERUSAKAN -->
    <div x-show="tab === 'kategori'" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start" style="display: none;">
        <div class="xl:col-span-4 border border-marun rounded-2xl p-5 bg-krem">
            <h3 class="text-lg font-semibold mb-4">Tambah Kategori Kerusakan</h3>
            <form action="{{ route('admin.kategori_kerusakan.store') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block mb-1 font-medium">Nama Kategori</label>
                    <input type="text" name="nama" required placeholder="Contoh: Kebocoran Atap / Wi-Fi"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Prioritas Default</label>
                    <select name="prioritas_default" class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                        <option value="Rendah">Rendah</option>
                        <option value="Sedang" selected>Sedang</option>
                        <option value="Tinggi">Tinggi</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1 font-medium">Deskripsi / Contoh Masalah</label>
                    <input type="text" name="keterangan" placeholder="Opsional"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <button type="submit" class="w-full bg-marun text-krem py-2.5 rounded-xl font-medium hover:opacity-90 cursor-pointer">
                    Simpan Kategori
                </button>
            </form>
        </div>

        <div class="xl:col-span-8 border border-marun rounded-2xl overflow-hidden bg-krem">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-marun border-collapse">
                    <thead>
                        <tr class="border-b border-marun bg-marun/[0.04]">
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold whitespace-nowrap">Kategori Kerusakan</th>
                            <th class="py-3 px-4 border-r border-marun text-center font-semibold whitespace-nowrap">Prioritas</th>
                            <th class="py-3 px-4 border-r border-marun text-left font-semibold min-w-[200px]">Keterangan</th>
                            <th class="py-3 px-4 text-center font-semibold whitespace-nowrap w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kategoriKerusakanList as $k)
                        <tr class="border-b border-marun last:border-b-0 hover:bg-marun/[0.02] transition">
                            <td class="py-3 px-4 border-r border-marun font-medium whitespace-nowrap">{{ $k['nama'] }}</td>
                            <td class="py-3 px-4 border-r border-marun text-center whitespace-nowrap">{{ $k['prioritas_default'] }}</td>
                            <td class="py-3 px-4 border-r border-marun">{{ $k['keterangan'] ?: '-' }}</td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" @click="editKategori = @js($k)"
                                        class="border border-marun text-marun hover:bg-marun hover:text-krem text-xs px-3 py-1 rounded-full cursor-pointer">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.kategori_kerusakan.destroy', $k['id']) }}" method="POST"
                                        onsubmit="return confirm('Hapus kategori {{ $k['nama'] }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-red-700 text-white text-xs px-3 py-1 rounded-full cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-marun/70">Belum ada kategori kerusakan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kamar -->
    <div x-show="editKamar !== null" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl text-marun" x-if="editKamar !== null">
            <div>
                <h3 class="text-xl font-semibold mb-4" x-text="'Atur ' + editKamar.nomor_kamar"></h3>
                <form :action="'{{ url('/admin/kamar') }}/' + encodeURIComponent(editKamar.nomor_kamar)" method="POST" class="space-y-3 text-sm">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block mb-1 font-medium">Tipe / Zona Kamar</label>
                        <input type="text" name="tipe_kamar" x-model="editKamar.tipe_kamar" required
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Harga Sewa / Bulan (Rp)</label>
                        <input type="number" name="harga_sewa" x-model="editKamar.harga_sewa" min="0" required
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Status Ketersediaan</label>
                        <select name="status" x-model="editKamar.status" class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                            <option value="Tersedia">Tersedia</option>
                            <option value="Perbaikan">Perbaikan</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Catatan</label>
                        <input type="text" name="catatan" x-model="editKamar.catatan"
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editKamar = null" class="px-4 py-1.5 border border-marun rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-1.5 bg-marun text-krem rounded-xl cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Fasilitas -->
    <div x-show="editFasilitas !== null" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl text-marun" x-if="editFasilitas !== null">
            <div>
                <h3 class="text-xl font-semibold mb-4">Edit Fasilitas Kost</h3>
                <form :action="'{{ url('/admin/fasilitas') }}/' + editFasilitas.id" method="POST" class="space-y-3 text-sm">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block mb-1 font-medium">Nama Fasilitas</label>
                        <input type="text" name="nama" x-model="editFasilitas.nama" required
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Kategori</label>
                        <select name="kategori" x-model="editFasilitas.kategori" class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                            <option value="Dalam Kamar">Dalam Kamar</option>
                            <option value="Umum">Umum</option>
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Keterangan</label>
                        <input type="text" name="keterangan" x-model="editFasilitas.keterangan"
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="aktif" value="1" :checked="Boolean(editFasilitas.aktif)">
                        <span>Fasilitas Aktif</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editFasilitas = null" class="px-4 py-1.5 border border-marun rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-1.5 bg-marun text-krem rounded-xl cursor-pointer">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kategori Kerusakan -->
    <div x-show="editKategori !== null" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl text-marun" x-if="editKategori !== null">
            <div>
                <h3 class="text-xl font-semibold mb-4">Edit Kategori Kerusakan</h3>
                <form :action="'{{ url('/admin/kategori-kerusakan') }}/' + editKategori.id" method="POST" class="space-y-3 text-sm">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block mb-1 font-medium">Nama Kategori</label>
                        <input type="text" name="nama" x-model="editKategori.nama" required
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Prioritas Default</label>
                        <select name="prioritas_default" x-model="editKategori.prioritas_default" class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                            <option value="Rendah">Rendah</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Tinggi">Tinggi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Keterangan</label>
                        <input type="text" name="keterangan" x-model="editKategori.keterangan"
                            class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editKategori = null" class="px-4 py-1.5 border border-marun rounded-xl cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-1.5 bg-marun text-krem rounded-xl cursor-pointer">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection