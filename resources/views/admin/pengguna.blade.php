@extends('layouts.app')
@section('title', 'Data Pengguna')

@section('navbar')
    @include('components.navbar-dashboard', [
        'title' => 'Data Pengguna', 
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
@php
    $listKamarForm = [
        'Kamar 1', 'Kamar 2', 'Kamar 3', 'Kamar 4', 'Kamar 5', 'Kamar 6',
        'Kamar 7', 'Kamar 8', 'Kamar 9', 'Kamar 10', 'Kamar 11', 'Kamar 12', 'Kamar 13',
    ];

    $kamarTerpakaiSet = [];

    $kamarDariUsers = \Illuminate\Support\Facades\DB::table('users')
        ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
        ->whereNotNull('nomor_kamar')
        ->pluck('nomor_kamar');

    foreach ($kamarDariUsers as $km) {
        $bersih = strtolower(trim((string) $km));
        if ($bersih !== '') {
            $kamarTerpakaiSet[$bersih] = true;
        }
    }

    if (\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
        $bookingCols = \Illuminate\Support\Facades\Schema::getColumnListing('bookings');
        $queryBooking = \Illuminate\Support\Facades\DB::table('bookings');

        if (in_array('status', $bookingCols, true)) {
            $queryBooking->whereNotIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(COALESCE(status, "")))'), [
                'ditolak', 'rejected', 'batal', 'cancelled', 'selesai', 'expired'
            ]);
        }

        $kolomKamarBooking = in_array('nomor_kamar', $bookingCols, true)
            ? 'nomor_kamar'
            : (in_array('kamar', $bookingCols, true) ? 'kamar' : null);

        if ($kolomKamarBooking) {
            foreach ($queryBooking->pluck($kolomKamarBooking) as $kmBooking) {
                $bersih = strtolower(trim((string) $kmBooking));
                if ($bersih !== '') {
                    $kamarTerpakaiSet[$bersih] = true;
                }
            }
        }
    }
@endphp

<div class="max-w-7xl mx-auto px-6 py-4 space-y-5" x-data="{
    openTambah: {{ $errors->any() && old('_form_type') === 'tambah' ? 'true' : 'false' }},
    openEdit: {{ $errors->any() && old('_form_type') === 'edit' ? 'true' : 'false' }},
    editId: {{ old('_edit_id') ? (int) old('_edit_id') : 'null' }},
    editName: @js(old('name', '')),
    editNoHp: @js(old('no_hp', '')),
    editRole: @js(old('role', 'Penyewa')),
    editKamar: @js(old('nomor_kamar', '')),
    newRole: @js(in_array(old('role'), ['Admin', 'Petugas']) ? old('role') : 'Petugas')
}">

    <!-- Notifikasi Sukses / Error -->
    @if(session('success'))
    <div class="px-5 py-3 rounded-2xl border border-marun bg-marun text-krem text-sm flex items-center justify-between">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="px-5 py-3 rounded-2xl border border-red-800 bg-red-900/10 text-red-900 text-sm">
        {{ $errors->first() }}
    </div>
    @endif

    <!-- Filter, Pencarian & Tombol Tambah Pengguna -->
    <div class="flex flex-col lg:flex-row gap-3 justify-between items-stretch lg:items-center">
        <form method="GET" action="{{ route('admin.pengguna') }}" class="flex flex-col sm:flex-row gap-3 flex-1">
            <input type="text" name="search" value="{{ request('search') }}"
                placeholder="Cari nama, email, atau nomor kamar..."
                class="border border-marun rounded-full px-5 py-2.5 text-sm bg-transparent text-marun w-full sm:w-80 focus:outline-none">

            <div class="flex gap-2">
                <select name="role" onchange="this.form.submit()"
                    class="border border-marun rounded-full px-5 py-2.5 text-sm bg-krem text-marun focus:outline-none cursor-pointer">
                    @foreach(['Semua Role', 'Admin', 'Petugas', 'Penyewa', 'Calon Penyewa'] as $r)
                        <option value="{{ $r }}" {{ request('role') === $r ? 'selected' : '' }}>{{ $r }}</option>
                    @endforeach
                </select>
                <button type="submit" class="bg-marun text-krem px-6 py-2.5 rounded-full text-sm hover:opacity-90 cursor-pointer">
                    Cari
                </button>
            </div>
        </form>

        <button type="button" @click="newRole = 'Petugas'; openTambah = true"
            class="bg-marun text-krem px-5 py-2.5 rounded-full text-sm font-medium hover:opacity-90 transition cursor-pointer shrink-0 text-center">
            + Tambah Pengguna
        </button>
    </div>

    <!-- Tabel Data Pengguna -->
    <div class="border border-marun rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="border-b border-marun bg-marun/[0.04] text-marun">
                        <th class="py-3 px-3 border-r border-marun text-center font-medium w-12">No</th>
                        <th class="py-3 px-4 border-r border-marun text-left font-medium">Nama Lengkap</th>
                        <th class="py-3 px-4 border-r border-marun text-left font-medium">Email</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">No. HP</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Nomor Kamar</th>
                        <th class="py-3 px-4 border-r border-marun text-center font-medium">Role</th>
                        <th class="py-3 px-4 text-center font-medium w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-marun">
                    @forelse($penggunas as $i => $u)
                    <tr class="hover:bg-marun/[0.02] transition">
                        <td class="py-3.5 px-3 border-r border-marun text-center">{{ $i + 1 }}</td>
                        <td class="py-3.5 px-4 border-r border-marun font-medium">{{ $u->name }}</td>
                        <td class="py-3.5 px-4 border-r border-marun">{{ $u->email }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">{{ $u->no_hp ?? '-' }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">{{ $u->nomor_kamar ?? '-' }}</td>
                        <td class="py-3.5 px-4 border-r border-marun text-center">
                            @php
                                $badge = match($u->role) {
                                    'Admin' => 'bg-marun text-krem',
                                    'Petugas' => 'bg-[#EFE365] text-marun',
                                    'Penyewa' => 'bg-[#8DF58C] text-marun',
                                    default => 'border border-marun text-marun',
                                };
                            @endphp
                            <span class="px-3.5 py-1 rounded-full text-xs font-medium inline-block {{ $badge }}">{{ $u->role }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button"
                                    @click="
                                        editId = {{ $u->id }};
                                        editName = @js($u->name ?? $u->nama ?? '');
                                        editNoHp = @js($u->no_hp ?? $u->no_tlp ?? '');
                                        editRole = @js($u->role ?? 'Penyewa');
                                        editKamar = @js($u->nomor_kamar ?? '');
                                        openEdit = true;
                                    "
                                    class="border border-marun text-marun hover:bg-marun hover:text-krem text-xs font-medium px-3.5 py-1.5 rounded-full transition cursor-pointer">
                                    Edit
                                </button>

                                @if(strtolower($u->role ?? '') !== 'admin')
                                <form action="{{ route('admin.pengguna.destroy', $u->id) }}" method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus {{ $u->name }} beserta seluruh data booking dan tagihannya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="bg-red-700 hover:bg-red-800 text-white text-xs font-medium px-3.5 py-1.5 rounded-full transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-marun/70">Data pengguna tidak ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Pengguna Baru (Khusus Petugas & Admin) -->
    <div x-show="openTambah" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl text-marun">
            <h3 class="text-2xl font-semibold mb-4">Tambah Pengguna Baru</h3>
            <form action="{{ route('admin.pengguna.store') }}" method="POST" class="space-y-4 text-sm">
                @csrf
                <input type="hidden" name="_form_type" value="tambah">
                <div>
                    <label class="block mb-1 font-medium">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('_form_type') === 'tambah' ? old('name') : '' }}" required
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Email</label>
                    <input type="email" name="email" value="{{ old('_form_type') === 'tambah' ? old('email') : '' }}" required
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="{{ old('_form_type') === 'tambah' ? old('no_hp') : '' }}" required
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Role</label>
                    <select name="role" x-model="newRole" required
                        class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                        <option value="Petugas">Petugas</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1 font-medium">
                        Password (Opsional, default:
                        <span class="font-semibold" x-text="newRole === 'Admin' ? 'admin123' : 'petugas123'"></span>)
                    </label>
                    <input type="password" name="password"
                        :placeholder="newRole === 'Admin' ? &quot;Kosongkan untuk pakai 'admin123'&quot; : &quot;Kosongkan untuk pakai 'petugas123'&quot;"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div class="flex justify-end gap-3 pt-3">
                    <button type="button" @click="openTambah = false"
                        class="px-4 py-1.5 border border-marun rounded-xl cursor-pointer">Batal</button>
                    <button type="submit"
                        class="px-5 py-1.5 bg-marun text-krem rounded-xl hover:opacity-90 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Data Pengguna -->
    <div x-show="openEdit" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none;">
        <div class="bg-krem border-2 border-marun rounded-2xl max-w-md w-full p-6 shadow-2xl text-marun">
            <h3 class="text-2xl font-semibold mb-4">Edit Data Pengguna</h3>
            <form :action="'{{ url('/admin/pengguna') }}/' + editId" method="POST" class="space-y-4 text-sm">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form_type" value="edit">
                <input type="hidden" name="_edit_id" :value="editId">
                <div>
                    <label class="block mb-1 font-medium">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editName" required
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" x-model="editNoHp" required
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div>
                    <label class="block mb-1 font-medium">Role</label>
                    <select name="role" x-model="editRole" required
                        class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                        <option value="Penyewa">Penyewa</option>
                        <option value="Petugas">Petugas</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div x-show="editRole === 'Penyewa'">
                    <label class="block mb-1 font-medium">Nomor Kamar</label>
                    <select name="nomor_kamar" x-model="editKamar"
                        class="w-full bg-krem border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                        <option value="">-- Pilih Nomor Kamar --</option>
                        @foreach($listKamarForm as $km)
                            @php $isTaken = isset($kamarTerpakaiSet[strtolower($km)]); @endphp
                            <option value="{{ $km }}"
                                :disabled="{{ $isTaken ? 'true' : 'false' }} && editKamar.toLowerCase() !== '{{ strtolower($km) }}'">
                                {{ $km }}{{ $isTaken ? ' (Sudah Terisi / Dibooking)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block mb-1 font-medium">Password Baru (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password"
                        class="w-full bg-transparent border border-marun rounded-xl px-3.5 py-2 focus:outline-none">
                </div>
                <div class="flex justify-end gap-3 pt-3">
                    <button type="button" @click="openEdit = false"
                        class="px-4 py-1.5 border border-marun rounded-xl cursor-pointer">Batal</button>
                    <button type="submit"
                        class="px-5 py-1.5 bg-marun text-krem rounded-xl hover:opacity-90 cursor-pointer">Update</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection