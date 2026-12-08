<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class KostController extends Controller
{
    public function home()
    {
        return view('home');
    }

    public function sewa()
    {
        $bookingUser = null;
        $userPenyewa = null;

        $emailCek = session('user_email') ?? session('last_booking_email');

        if ($emailCek) {
            $bookingUser = DB::table('bookings')
                ->where('email', $emailCek)
                ->orderByDesc('id')
                ->first();

            if ($bookingUser && $bookingUser->status === 'Berhasil') {
                $userPenyewa = DB::table('users')
                    ->where('email', $emailCek)
                    ->first();
            }
        }

        return view('sewa', compact('bookingUser', 'userPenyewa'));
    }

    public function storeBooking(Request $request)
    {
        $request->validate([
            'nama' => 'required|string',
            'no_hp' => 'required|string',
            'email' => 'required|email',
            'kategori_kamar' => 'required|string',
        ]);

        $email = strtolower(trim($request->email));

        DB::table('bookings')->insert([
            'nama' => $request->nama,
            'no_hp' => $request->no_hp,
            'email' => $email,
            'kategori_kamar' => $request->kategori_kamar,
            'status' => 'Menunggu',
            'created_at' => now(),
        ]);

        session(['last_booking_email' => $email]);

        return back()->with('success', 'Pengajuan booking berhasil dikirim! Mohon tunggu verifikasi dari Admin.');
    }

    // ==========================================
    // HALAMAN ADMIN: VERIFIKASI BOOKING (ACC / TOLAK)
    // ==========================================

    public function adminBooking()
    {
        $bookings = DB::table('bookings')
            ->orderByDesc('id')
            ->get();

        return view('admin.booking', compact('bookings'));
    }

    public function approveBooking($id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        if (!$booking) {
            return back();
        }

        // 1. Ubah status booking menjadi Berhasil
        DB::table('bookings')->where('id', $id)->update([
            'status' => 'Berhasil',
            'updated_at' => now(),
        ]);

        // 2. Generate Kode Unik ID Penyewa & Nomor Kamar
        $kodeUnik = 'PNY-' . rand(1000, 9999);
        $nomorKamar = 'Kamar ' . rand(1, 15);
        $email = strtolower(trim($booking->email));

        $existingUser = DB::table('users')->where('email', $email)->first();

        if ($existingUser) {
            $kodeFinal = $existingUser->kode_penyewa ?? $kodeUnik;
            $kamarFinal = $existingUser->nomor_kamar ?? $nomorKamar;

            DB::table('users')->where('id', $existingUser->id)->update([
                'name' => $booking->nama,
                'no_hp' => $booking->no_hp,
                'role' => 'Penyewa',
                'kode_penyewa' => $kodeFinal,
                'nomor_kamar' => $kamarFinal,
                'updated_at' => now(),
            ]);
            $userId = $existingUser->id;
        } else {
            $kodeFinal = $kodeUnik;
            $kamarFinal = $nomorKamar;

            $userId = DB::table('users')->insertGetId([
                'kode_penyewa' => $kodeFinal,
                'name' => $booking->nama,
                'username' => explode('@', $email)[0] . rand(10, 99),
                'email' => $email,
                'no_hp' => $booking->no_hp,
                'role' => 'Penyewa',
                'nomor_kamar' => $kamarFinal,
                'password' => Hash::make('password'),
                'created_at' => now(),
            ]);
        }

        // 3. Catat ke tabel tagihan sebagai Lunas (Transfer Bank)
        DB::table('tagihans')->insert([
            'user_id' => $userId,
            'nomor_kamar' => $kamarFinal,
            'bulan_tagihan' => now()->translatedFormat('F Y'),
            'jatuh_tempo' => now()->addMonth(),
            'jumlah' => 1300000,
            'metode_pembayaran' => 'Transfer Bank',
            'status_pembayaran' => 'Lunas',
            'created_at' => now(),
        ]);

        return back()->with('success', "Booking atas nama {$booking->nama} berhasil di-ACC! Kode unik ({$kodeFinal}) telah aktif.");
    }

    public function rejectBooking($id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        if ($booking) {
            DB::table('bookings')->where('id', $id)->update([
                'status' => 'Gagal',
                'updated_at' => now(),
            ]);
            return back()->with('error_msg', "Pengajuan booking atas nama {$booking->nama} telah ditolak.");
        }

        return back();
    }

    // ==========================================
    // PENGADUAN & VERIFIKASI KODE UNIK PENYEWA
    // ==========================================

    public function pengaduanIndex()
    {
        $penyewaId = session('penyewa_verified_id') ?? session('user_id');

        $query = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor')
            ->orderByDesc('pengaduans.id');

        if ($penyewaId) {
            $query->where('pengaduans.user_id', $penyewaId);
        }

        $pengaduans = $query->get()
            ->map(function ($item) {
                $item->user = (object)['name' => $item->pelapor];
                return $item;
            });

        return view('pengaduan.index', compact('pengaduans'));
    }

    public function verifyPenyewa(Request $request)
    {
        $kode = strtoupper(trim($request->kode_penyewa));

        $user = DB::table('users')
            ->where('kode_penyewa', $kode)
            ->where('role', 'Penyewa')
            ->first();

        if (!$user) {
            return back()->withErrors([
                'kode_penyewa' => 'Kode Unik ID Penyewa tidak valid atau pengajuan Anda belum di-ACC oleh Admin.'
            ]);
        }

        session([
            'penyewa_verified_id' => $user->id,
            'penyewa_verified_nama' => $user->name,
            'penyewa_verified_kode' => $user->kode_penyewa,
            'penyewa_verified_kamar' => $user->nomor_kamar,
        ]);

        return redirect()->route('pengaduan.cek');
    }

    public function storePengaduan(Request $request)
    {
        if (!session('penyewa_verified_id')) {
            return redirect()->route('pengaduan.cek');
        }

        $path = null;
        if ($request->hasFile('foto_kerusakan')) {
            $path = $request->file('foto_kerusakan')->store('pengaduan', 'public');
        }

        DB::table('pengaduans')->insert([
            'user_id' => session('penyewa_verified_id'),
            'kategori' => $request->kategori,
            'lokasi' => $request->lokasi,
            'deskripsi' => $request->deskripsi,
            'foto_kerusakan' => $path,
            'status' => 'Belum diperbaiki',
            'created_at' => now(),
        ]);

        return back()->with('pengaduan_terkirim', true);
    }

    // ==========================================
    // AUTENTIKASI GOOGLE & DETEKSI ROLE EMAIL
    // ==========================================

    public function showLogin()
    {
        return view('auth.login');
    }

    public function processGoogleLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = strtolower(trim($request->email));
        $user = DB::table('users')->where('email', $email)->first();

        if ($user) {
            if (!Hash::check($request->password, $user->password)) {
                return back()->withInput()->withErrors(['email' => 'Kata sandi Google yang Anda masukkan salah.']);
            }
        } else {
            $namaDefault = ucfirst(explode('@', $email)[0]);
            $id = DB::table('users')->insertGetId([
                'name' => $namaDefault,
                'username' => explode('@', $email)[0] . rand(10, 99),
                'email' => $email,
                'no_hp' => '-',
                'role' => 'Calon Penyewa',
                'password' => Hash::make($request->password),
                'created_at' => now(),
            ]);
            $user = DB::table('users')->where('id', $id)->first();
        }

        session([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
        ]);

        return match ($user->role) {
            'Admin' => redirect()->route('admin.dashboard'),
            'Petugas' => redirect()->route('petugas.dashboard'),
            'Penyewa' => redirect()->route('penyewa.dashboard'),
            default => redirect()->route('home'),
        };
    }

    public function logout()
    {
        session()->forget([
            'user_id',
            'user_name',
            'user_email',
            'user_role',
            'last_booking_email',
            'penyewa_verified_id',
            'penyewa_verified_nama',
            'penyewa_verified_kode',
            'penyewa_verified_kamar',
        ]);
        return redirect()->route('home');
    }

    // ==========================================
    // DASHBOARD ADMIN, PETUGAS & PENYEWA
    // ==========================================

    public function adminDashboard()
    {
        $totalPengguna = DB::table('users')->count();
        $totalPengaduan = DB::table('pengaduans')->count();
        $totalKerusakan = DB::table('pengaduans')->where('status', '!=', 'Selesai')->count();
        $totalTransaksi = DB::table('tagihans')->count();

        $pengaduanTerbaru = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor')
            ->orderByDesc('pengaduans.id')
            ->limit(6)
            ->get()
            ->map(function ($item) {
                $item->user = (object)['name' => $item->pelapor];
                return $item;
            });

        $kategoriCounts = DB::table('pengaduans')
            ->select('kategori', DB::raw('count(*) as total'))
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->toArray();

        return view('admin.dashboard', compact(
            'totalPengguna',
            'totalPengaduan',
            'totalKerusakan',
            'totalTransaksi',
            'pengaduanTerbaru',
            'kategoriCounts'
        ));
    }

    public function petugasDashboard()
    {
        $totalPengelolaan = DB::table('pengaduans')->count();
        $dalamProses = DB::table('pengaduans')->whereIn('status', ['Dalam Perbaikan', 'Sedang diperbaiki'])->count();
        $menunggu = DB::table('pengaduans')->where('status', 'Belum diperbaiki')->count();

        $pengaduanTerbaru = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor')
            ->orderByDesc('pengaduans.id')
            ->limit(6)
            ->get();

        $kategoriCounts = DB::table('pengaduans')
            ->select('kategori', DB::raw('count(*) as total'))
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->toArray();

        return view('petugas.dashboard', compact(
            'totalPengelolaan',
            'dalamProses',
            'menunggu',
            'pengaduanTerbaru',
            'kategoriCounts'
        ));
    }

    public function penyewaDashboard()
    {
        $userId = session('user_id', 1);
        $user = DB::table('users')->where('id', $userId)->first();

        $pengaduanSaya = DB::table('pengaduans')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        $tagihanTerbaru = DB::table('tagihans')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->first();

        $pengumumans = DB::table('pengumumans')->get();

        return view('penyewa.dashboard', compact(
            'user',
            'pengaduanSaya',
            'tagihanTerbaru',
            'pengumumans'
        ));
    }

    // ==========================================
    // HALAMAN TAGIHAN PEMBAYARAN PENYEWA
    // ==========================================

    public function penyewaTagihan()
    {
        $userId = session('user_id', 1);
        $user = DB::table('users')->where('id', $userId)->first();

        $tagihanAktif = DB::table('tagihans')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->first();

        $riwayatTagihan = DB::table('tagihans')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        return view('penyewa.tagihan', compact('user', 'tagihanAktif', 'riwayatTagihan'));
    }

    // ==========================================
    // PETUGAS: VERIFIKASI PENGADUAN & RIWAYAT PENANGANAN
    // ==========================================

    public function petugasVerifikasi($id = null)
    {
        $semuaPengaduan = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor', 'users.nomor_kamar')
            ->orderByDesc('pengaduans.id')
            ->get();

        $detail = $id
            ? $semuaPengaduan->where('id', $id)->first()
            : $semuaPengaduan->first();

        return view('petugas.verifikasi', compact('detail', 'semuaPengaduan'));
    }

    public function petugasUpdateVerifikasi(Request $request, $id)
    {
        $statusFix = ($request->status === 'Sedang diperbaiki') ? 'Dalam Perbaikan' : $request->status;

        $dataUpdate = [
            'status' => $statusFix,
            'prioritas' => $request->prioritas ?? 'Sedang',
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('pengaduans', 'tanggapan')) {
            $dataUpdate['tanggapan'] = $request->tanggapan;
        }

        if ($request->hasFile('bukti_perbaikan')) {
            $path = $request->file('bukti_perbaikan')->store('bukti_perbaikan', 'public');
            if (Schema::hasColumn('pengaduans', 'bukti_perbaikan')) {
                $dataUpdate['bukti_perbaikan'] = $path;
            }
        }

        DB::table('pengaduans')->where('id', $id)->update($dataUpdate);

        return redirect()->route('petugas.riwayat')->with('success', 'Status dan verifikasi pengaduan berhasil disimpan!');
    }

    public function petugasRiwayat(Request $request)
    {
        $query = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor', 'users.nomor_kamar')
            ->orderByDesc('pengaduans.id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('pengaduans.kategori', 'like', "%{$search}%")
                    ->orWhere('pengaduans.lokasi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('pengaduans.status', $request->status);
        }

        $riwayat = $query->get();

        return view('petugas.riwayat', compact('riwayat'));
    }

    public function petugasUpdateStatusCepat(Request $request, $id)
    {
        $statusFix = ($request->status === 'Sedang diperbaiki') ? 'Dalam Perbaikan' : $request->status;

        DB::table('pengaduans')->where('id', $id)->update([
            'status' => $statusFix,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status penanganan berhasil diperbarui!');
    }
}
