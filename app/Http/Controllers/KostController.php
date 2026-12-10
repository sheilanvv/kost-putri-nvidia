<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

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

        // Hanya cek session milik Penyewa / Calon Penyewa (tidak tercampur session Admin/Petugas)
        $emailCek = session('penyewa_email') ?? session('last_booking_email');

        if ($emailCek) {
            $bookingUser = DB::table('bookings')
                ->where('email', $emailCek)
                ->orderByDesc('id')
                ->first();

            if ($bookingUser && $bookingUser->status === 'Berhasil') {
                $userPenyewa = DB::table('users')
                    ->where('email', $emailCek)
                    ->whereIn('role', ['Penyewa', 'Calon Penyewa'])
                    ->first();
            }
        }

        return view('sewa', compact('bookingUser', 'userPenyewa'));
    }

    public function storeBooking(Request $request)
    {
        if (!session('penyewa_id')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Silakan login dengan akun Penyewa terlebih dahulu sebelum melakukan booking kamar.',
            ]);
        }

        $request->validate([
            'nama' => 'required|string',
            'no_hp' => 'required|string',
            'email' => 'required|email',
            'kategori_kamar' => 'required|string',
        ]);

        $email = strtolower(trim(session('penyewa_email') ?? $request->email));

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
    // PROTEKSI ROLE TERPISAH (ADMIN, PETUGAS, PENYEWA)
    // ==========================================

    private function cekAksesAdmin()
    {
        if (!session('admin_id')) {
            return redirect()->route('admin.login');
        }
        return null;
    }

    private function cekAksesPetugas()
    {
        if (!session('petugas_id')) {
            return redirect()->route('petugas.login');
        }
        return null;
    }

    private function cekAksesPenyewa()
    {
        if (!session('penyewa_id')) {
            return redirect()->route('login');
        }
        return null;
    }

    private function cariKamarKosong(): string
    {
        $kamarTerpakai = DB::table('users')
            ->where('role', 'Penyewa')
            ->whereNotNull('nomor_kamar')
            ->pluck('nomor_kamar')
            ->toArray();

        for ($i = 1; $i <= 15; $i++) {
            $kandidat = 'Kamar ' . $i;
            if (!in_array($kandidat, $kamarTerpakai)) {
                return $kandidat;
            }
        }

        return 'Kamar ' . rand(1, 15);
    }

    // ==========================================
    // LOGIN & LOGOUT KHUSUS ADMIN
    // ==========================================

    public function showAdminLogin()
    {
        if (session('admin_id')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function processAdminLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($request->email));
        $admin = DB::table('users')
            ->where('email', $email)
            ->where('role', 'Admin')
            ->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password Admin salah!']);
        }

        session([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'admin_email' => $admin->email,
        ]);

        return redirect()->route('admin.dashboard');
    }

    public function adminLogout()
    {
        session()->forget(['admin_id', 'admin_name', 'admin_email']);
        return redirect()->route('admin.login');
    }

    // ==========================================
    // LOGIN & LOGOUT KHUSUS PETUGAS
    // ==========================================

    public function showPetugasLogin()
    {
        if (session('petugas_id')) {
            return redirect()->route('petugas.dashboard');
        }

        return view('petugas.login');
    }

    public function processPetugasLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($request->email));
        $petugas = DB::table('users')
            ->where('email', $email)
            ->where('role', 'Petugas')
            ->first();

        if (!$petugas || !Hash::check($request->password, $petugas->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password Petugas salah!']);
        }

        session([
            'petugas_id' => $petugas->id,
            'petugas_name' => $petugas->name,
            'petugas_email' => $petugas->email,
        ]);

        return redirect()->route('petugas.dashboard');
    }

    public function petugasLogout()
    {
        session()->forget(['petugas_id', 'petugas_name', 'petugas_email']);
        return redirect()->route('petugas.login');
    }

    // ==========================================
    // HALAMAN ADMIN: DATA PENGGUNA, PENGADUAN, TRANSAKSI & BOOKING
    // ==========================================

    public function adminPengguna(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $query = DB::table('users')->orderByDesc('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nomor_kamar', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->role !== 'Semua Role') {
            $query->where('role', $request->role);
        }

        $penggunas = $query->get();

        return view('admin.pengguna', compact('penggunas'));
    }

    public function adminPengaduan(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $query = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor', 'users.nomor_kamar')
            ->orderByDesc('pengaduans.id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('pengaduans.deskripsi', 'like', "%{$search}%")
                    ->orWhere('pengaduans.lokasi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('pengaduans.status', $request->status);
        }

        $pengaduans = $query->get();

        return view('admin.pengaduan', compact('pengaduans'));
    }

    public function adminTransaksi(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $query = DB::table('tagihans')
            ->join('users', 'tagihans.user_id', '=', 'users.id')
            ->select('tagihans.*', 'users.name as nama_penyewa')
            ->orderByDesc('tagihans.id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('tagihans.nomor_kamar', 'like', "%{$search}%")
                    ->orWhere('tagihans.bulan_tagihan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('tagihans.status_pembayaran', $request->status);
        }

        $transaksis = $query->get();

        return view('admin.transaksi', compact('transaksis'));
    }

    public function adminBooking(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $query = DB::table('bookings')->orderByDesc('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('status', $request->status);
        }

        $bookings = $query->get();

        return view('admin.booking', compact('bookings'));
    }

    public function approveBooking($id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $booking = DB::table('bookings')->where('id', $id)->first();
        if (!$booking) {
            return back();
        }

        DB::table('bookings')->where('id', $id)->update([
            'status' => 'Berhasil',
            'updated_at' => now(),
        ]);

        $nomorKamar = $this->cariKamarKosong();
        $email = strtolower(trim($booking->email));

        $existingUser = DB::table('users')->where('email', $email)->first();

        if ($existingUser) {
            $kamarFinal = !empty($existingUser->nomor_kamar) ? $existingUser->nomor_kamar : $nomorKamar;

            DB::table('users')->where('id', $existingUser->id)->update([
                'name' => $booking->nama,
                'no_hp' => $booking->no_hp,
                'role' => 'Penyewa',
                'nomor_kamar' => $kamarFinal,
                'updated_at' => now(),
            ]);
            $userId = $existingUser->id;
        } else {
            $kamarFinal = $nomorKamar;

            $userId = DB::table('users')->insertGetId([
                'name' => $booking->nama,
                'username' => explode('@', $email)[0] . rand(10, 99),
                'email' => $email,
                'no_hp' => $booking->no_hp,
                'role' => 'Penyewa',
                'nomor_kamar' => $kamarFinal,
                'password' => Hash::make(Str::random(16)),
                'created_at' => now(),
            ]);
        }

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

        return back()->with('success', "Booking atas nama {$booking->nama} berhasil di-ACC! Akun penyewa ({$kamarFinal}) telah aktif.");
    }

    public function rejectBooking($id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
    // PENGADUAN FASILITAS (LANGSUNG VIA AKUN PENYEWA)
    // ==========================================

    public function pengaduanIndex()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $user = DB::table('users')->where('id', $userId)->first();

        if (!$user || $user->role !== 'Penyewa' || empty($user->nomor_kamar)) {
            return redirect()->route('penyewa.dashboard');
        }

        $pengaduans = DB::table('pengaduans')
            ->join('users', 'pengaduans.user_id', '=', 'users.id')
            ->select('pengaduans.*', 'users.name as pelapor')
            ->where('pengaduans.user_id', $userId)
            ->orderByDesc('pengaduans.id')
            ->get()
            ->map(function ($item) {
                $item->user = (object)['name' => $item->pelapor];
                return $item;
            });

        return view('pengaduan.index', compact('pengaduans', 'user'));
    }

    public function storePengaduan(Request $request)
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $path = null;
        if ($request->hasFile('foto_kerusakan')) {
            $path = $request->file('foto_kerusakan')->store('pengaduan', 'public');
        }

        DB::table('pengaduans')->insert([
            'user_id' => session('penyewa_id'),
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
    // AUTENTIKASI GOOGLE OAUTH (KHUSUS PENYEWA / LANDING PAGE)
    // ==========================================

    public function showLogin()
    {
        if (session('penyewa_id')) {
            return redirect()->route('penyewa.dashboard');
        }

        return view('auth.login');
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Autentikasi Google dibatalkan atau gagal. Silakan coba lagi.',
            ]);
        }

        $email = strtolower(trim($googleUser->getEmail()));
        $namaGoogle = $googleUser->getName() ?: ucfirst(explode('@', $email)[0]);

        $user = DB::table('users')->where('email', $email)->first();

        // Tolak jika email terdaftar sebagai Admin atau Petugas di halaman login Penyewa
        if ($user && in_array($user->role, ['Admin', 'Petugas'])) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun ini terdaftar sebagai ' . $user->role . '. Silakan login melalui portal ' . $user->role . '.',
            ]);
        }

        $bookingAcc = DB::table('bookings')
            ->where('email', $email)
            ->where('status', 'Berhasil')
            ->orderByDesc('id')
            ->first();

        if ($user) {
            $updateData = [
                'name' => $user->name ?: $namaGoogle,
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('users', 'google_id')) {
                $updateData['google_id'] = $googleUser->getId();
            }

            if ($bookingAcc && $user->role === 'Calon Penyewa') {
                $updateData['role'] = 'Penyewa';
                $updateData['nomor_kamar'] = !empty($user->nomor_kamar) ? $user->nomor_kamar : $this->cariKamarKosong();
            }

            DB::table('users')->where('id', $user->id)->update($updateData);
            $user = DB::table('users')->where('id', $user->id)->first();
        } else {
            $roleAwal = $bookingAcc ? 'Penyewa' : 'Calon Penyewa';
            $kamarAwal = $bookingAcc ? $this->cariKamarKosong() : null;

            $insertData = [
                'name' => $namaGoogle,
                'username' => explode('@', $email)[0] . rand(10, 99),
                'email' => $email,
                'no_hp' => $bookingAcc->no_hp ?? '-',
                'role' => $roleAwal,
                'nomor_kamar' => $kamarAwal,
                'password' => Hash::make(Str::random(24)),
                'created_at' => now(),
            ];

            if (Schema::hasColumn('users', 'google_id')) {
                $insertData['google_id'] = $googleUser->getId();
            }

            $id = DB::table('users')->insertGetId($insertData);
            $user = DB::table('users')->where('id', $id)->first();
        }

        session([
            'penyewa_id' => $user->id,
            'penyewa_name' => $user->name,
            'penyewa_email' => $user->email,
            'penyewa_role' => $user->role,
        ]);

        return $user->role === 'Penyewa'
            ? redirect()->route('penyewa.dashboard')
            : redirect()->route('sewa');
    }

    public function logout()
    {
        session()->forget([
            'penyewa_id',
            'penyewa_name',
            'penyewa_email',
            'penyewa_role',
            'last_booking_email',
        ]);

        return redirect()->route('home');
    }

    // ==========================================
    // DASHBOARD ADMIN, PETUGAS & PENYEWA
    // ==========================================

    public function adminDashboard()
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $totalPengguna = DB::table('users')->count();
        $totalPengaduan = DB::table('pengaduans')->count();
        $totalKerusakan = DB::table('pengaduans')->where('status', '!=', 'Selesai')->count();

        $totalKapasitasKamar = 15;
        $kamarTerisi = DB::table('users')
            ->where('role', 'Penyewa')
            ->whereNotNull('nomor_kamar')
            ->where('nomor_kamar', '!=', '')
            ->distinct('nomor_kamar')
            ->count('nomor_kamar');
        $kamarTersedia = max(0, $totalKapasitasKamar - $kamarTerisi);

        $totalTransaksi = Schema::hasColumn('tagihans', 'status_pembayaran')
            ? DB::table('tagihans')->where('status_pembayaran', 'Lunas')->count()
            : DB::table('tagihans')->count();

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
            'kamarTersedia',
            'totalTransaksi',
            'pengaduanTerbaru',
            'kategoriCounts'
        ));
    }

    public function petugasDashboard()
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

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
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $user = DB::table('users')->where('id', $userId)->first();

        $bookingTerakhir = $user
            ? DB::table('bookings')->where('email', $user->email)->orderByDesc('id')->first()
            : null;

        $sudahPenyewa = $user && $user->role === 'Penyewa' && !empty($user->nomor_kamar);

        if (!$sudahPenyewa) {
            $pengaduanSaya = collect();
            $tagihanTerbaru = null;
            $pengumumans = collect();

            return view('penyewa.dashboard', compact(
                'user',
                'sudahPenyewa',
                'bookingTerakhir',
                'pengaduanSaya',
                'tagihanTerbaru',
                'pengumumans'
            ));
        }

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
            'sudahPenyewa',
            'bookingTerakhir',
            'pengaduanSaya',
            'tagihanTerbaru',
            'pengumumans'
        ));
    }

    // ==========================================
    // HALAMAN TAGIHAN & ROOM CHAT PENYEWA
    // ==========================================

    public function penyewaTagihan()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $user = DB::table('users')->where('id', $userId)->first();

        if (!$user || $user->role !== 'Penyewa' || empty($user->nomor_kamar)) {
            return redirect()->route('penyewa.dashboard');
        }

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

    public function penyewaPesanPengumuman()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $user = DB::table('users')->where('id', $userId)->first();

        $pengumumans = Schema::hasTable('pengumumans')
            ? DB::table('pengumumans')->orderByDesc('id')->get()
            : collect();

        $pesans = collect();
        if (Schema::hasTable('pesans')) {
            $query = DB::table('pesans')
                ->leftJoin('users', 'pesans.pengirim_id', '=', 'users.id')
                ->select('pesans.*', 'users.name as nama_pengirim', 'users.role as role_pengirim', 'users.nomor_kamar')
                ->orderBy('pesans.id', 'asc');

            if (Schema::hasColumn('pesans', 'pengirim_id') && Schema::hasColumn('pesans', 'penerima_id')) {
                $query->where(function ($q) use ($userId) {
                    $q->where('pesans.pengirim_id', $userId)
                      ->orWhere('pesans.penerima_id', $userId);
                });
            } elseif (Schema::hasColumn('pesans', 'pengirim_id')) {
                $query->where('pesans.pengirim_id', $userId);
            }

            $pesans = $query->get();
        }

        return view('penyewa.pesan-pengumuman', compact('user', 'pengumumans', 'pesans'));
    }

    public function penyewaStorePesan(Request $request)
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $request->validate([
            'pesan' => 'required|string',
        ]);

        $user = DB::table('users')->where('id', session('penyewa_id'))->first();

        if (Schema::hasTable('pesans')) {
            $data = [
                'created_at' => now(),
            ];

            if (Schema::hasColumn('pesans', 'pengirim_id')) {
                $data['pengirim_id'] = $user->id;
            }
            if (Schema::hasColumn('pesans', 'penerima_id')) {
                $petugas = DB::table('users')->where('role', 'Petugas')->first()
                    ?? DB::table('users')->where('role', 'Admin')->first();
                $data['penerima_id'] = $petugas->id ?? 1;
            }
            if (Schema::hasColumn('pesans', 'user_id')) {
                $data['user_id'] = $user->id;
            }
            if (Schema::hasColumn('pesans', 'subjek')) {
                $data['subjek'] = 'Pesan dari ' . $user->name . ' (' . ($user->nomor_kamar ?? '-') . ')';
            }
            if (Schema::hasColumn('pesans', 'nama')) {
                $data['nama'] = $user->name . ' (' . ($user->nomor_kamar ?? '-') . ')';
            }
            if (Schema::hasColumn('pesans', 'isi_pesan')) {
                $data['isi_pesan'] = $request->pesan;
            } elseif (Schema::hasColumn('pesans', 'isi')) {
                $data['isi'] = $request->pesan;
            } elseif (Schema::hasColumn('pesans', 'pesan')) {
                $data['pesan'] = $request->pesan;
            }

            DB::table('pesans')->insert($data);
        }

        return redirect()->route('penyewa.pesan_pengumuman');
    }

    // ==========================================
    // PETUGAS: VERIFIKASI PENGADUAN, RIWAYAT & ROOM CHAT
    // ==========================================

    public function petugasVerifikasi($id = null)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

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
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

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
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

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
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $statusFix = ($request->status === 'Sedang diperbaiki') ? 'Dalam Perbaikan' : $request->status;

        DB::table('pengaduans')->where('id', $id)->update([
            'status' => $statusFix,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status penanganan berhasil diperbarui!');
    }

    public function petugasPesanPengumuman(Request $request)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $daftarPenyewa = DB::table('users')
            ->where('role', 'Penyewa')
            ->orderBy('name')
            ->get();

        $activePenyewaId = $request->query('penyewa_id') ?? ($daftarPenyewa->first()->id ?? null);
        $activePenyewa = $activePenyewaId
            ? $daftarPenyewa->where('id', $activePenyewaId)->first()
            : null;

        $chatMessages = collect();
        if (Schema::hasTable('pesans') && $activePenyewa) {
            $query = DB::table('pesans')
                ->leftJoin('users', 'pesans.pengirim_id', '=', 'users.id')
                ->select('pesans.*', 'users.name as nama_pengirim', 'users.role as role_pengirim', 'users.nomor_kamar')
                ->orderBy('pesans.id', 'asc');

            if (Schema::hasColumn('pesans', 'pengirim_id') && Schema::hasColumn('pesans', 'penerima_id')) {
                $query->where(function ($q) use ($activePenyewa) {
                    $q->where('pesans.pengirim_id', $activePenyewa->id)
                      ->orWhere('pesans.penerima_id', $activePenyewa->id);
                });
            } elseif (Schema::hasColumn('pesans', 'pengirim_id')) {
                $query->where('pesans.pengirim_id', $activePenyewa->id);
            }

            $chatMessages = $query->get();
        }

        $pengumumans = Schema::hasTable('pengumumans')
            ? DB::table('pengumumans')->orderByDesc('id')->get()
            : collect();

        return view('petugas.pesan-pengumuman', compact(
            'daftarPenyewa',
            'activePenyewa',
            'chatMessages',
            'pengumumans'
        ));
    }

    public function petugasBalasPesan(Request $request)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $request->validate([
            'penerima_id' => 'required|integer',
            'pesan' => 'required|string',
        ]);

        if (Schema::hasTable('pesans')) {
            $pengirimId = session('petugas_id');
            $penerima = DB::table('users')->where('id', $request->penerima_id)->first();

            $data = [
                'created_at' => now(),
            ];

            if (Schema::hasColumn('pesans', 'pengirim_id')) {
                $data['pengirim_id'] = $pengirimId;
            }
            if (Schema::hasColumn('pesans', 'penerima_id')) {
                $data['penerima_id'] = $request->penerima_id;
            }
            if (Schema::hasColumn('pesans', 'subjek')) {
                $data['subjek'] = 'Chat dengan ' . ($penerima->name ?? 'Penyewa');
            }
            if (Schema::hasColumn('pesans', 'nama')) {
                $data['nama'] = session('petugas_name', 'Petugas Kost');
            }
            if (Schema::hasColumn('pesans', 'isi_pesan')) {
                $data['isi_pesan'] = $request->pesan;
            } elseif (Schema::hasColumn('pesans', 'isi')) {
                $data['isi'] = $request->pesan;
            } elseif (Schema::hasColumn('pesans', 'pesan')) {
                $data['pesan'] = $request->pesan;
            }

            DB::table('pesans')->insert($data);
        }

        return redirect()->route('petugas.pesan_pengumuman', ['penyewa_id' => $request->penerima_id]);
    }

    public function petugasStorePengumuman(Request $request)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
        ]);

        if (Schema::hasTable('pengumumans')) {
            $data = [
                'judul' => $request->judul,
                'isi' => $request->isi,
                'created_at' => now(),
            ];

            if (Schema::hasColumn('pengumumans', 'tanggal')) {
                $data['tanggal'] = now();
            }

            DB::table('pengumumans')->insert($data);
        }

        return back()->with('success', 'Pengumuman baru berhasil dipublikasikan!');
    }
}