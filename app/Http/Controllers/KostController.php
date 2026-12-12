<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;



class KostController extends Controller
{
    public function home()
    {
        $masterKost = $this->loadMasterKostData();

        $fasilitasAktif = array_values(array_map(function ($item) {
            $item['ikon'] = $this->resolveFasilitasIcon($item);
            return $item;
        }, array_filter(
            $masterKost['fasilitas'] ?? [],
            fn($item) => !empty($item['aktif'])
        )));

        return view('home', compact('fasilitasAktif'));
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

        $masterKost = $this->loadMasterKostData();
        $fasilitasAktif = array_values(array_map(function ($item) {
            $item['ikon'] = $this->resolveFasilitasIcon($item);
            return $item;
        }, array_filter(
            $masterKost['fasilitas'] ?? [],
            fn($item) => !empty($item['aktif'])
        )));

        return view('sewa', compact('bookingUser', 'userPenyewa', 'fasilitasAktif'));
    }

   public function storeBooking(Request $request)
    {
        $request->validate([
            'nama' => 'required|string',
            'no_hp' => 'required|string',
            'email' => 'required|email',
            'nomor_kamar' => 'required|string',
            'kategori_kamar' => 'required|string',
        ]);

        $nomorKamar = trim($request->nomor_kamar);

        // Cek apakah kamar sudah ditempati Penyewa aktif
        $terisiUser = DB::table('users')
            ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
            ->where('nomor_kamar', $nomorKamar)
            ->exists();

        // Cek apakah kamar sedang dibooking / sudah di-ACC di tabel bookings
        $terisiBooking = Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'nomor_kamar')
            ? DB::table('bookings')
                ->whereIn('status', ['Berhasil', 'Diterima', 'Disetujui', 'Menunggu', 'Pending'])
                ->where('nomor_kamar', $nomorKamar)
                ->exists()
            : false;

        if ($terisiUser || $terisiBooking) {
            return back()->withInput()->withErrors([
                'nomor_kamar' => $nomorKamar . ' sudah terisi! Silakan pilih nomor kamar lain yang masih tersedia.',
            ]);
        }

        $email = strtolower(trim($request->email));
        $nama = trim($request->nama);
        $noHp = trim($request->no_hp);
        $userExisting = DB::table('users')->where('email', $email)->first();

        $bookingCols = Schema::getColumnListing('bookings');
        $bookingData = [];

        if (in_array('user_id', $bookingCols))       $bookingData['user_id'] = $userExisting->id ?? null;
        if (in_array('nama', $bookingCols))          $bookingData['nama'] = $nama;
        if (in_array('name', $bookingCols))          $bookingData['name'] = $nama;
        if (in_array('email', $bookingCols))         $bookingData['email'] = $email;
        if (in_array('no_hp', $bookingCols))         $bookingData['no_hp'] = $noHp;
        if (in_array('no_tlp', $bookingCols))        $bookingData['no_tlp'] = $noHp;
        if (in_array('nomor_telepon', $bookingCols)) $bookingData['nomor_telepon'] = $noHp;

        // Simpan kategori beserta info kamar pilihan
        $kategoriFull = $nomorKamar . ' - ' . trim($request->kategori_kamar);
        if (in_array('kategori_kamar', $bookingCols)) $bookingData['kategori_kamar'] = $kategoriFull;
        if (in_array('kategori', $bookingCols))      $bookingData['kategori'] = $kategoriFull;

        // Utamakan nomor kamar yang baru dipilih dari form booking
        if (in_array('nomor_kamar', $bookingCols))   $bookingData['nomor_kamar'] = $nomorKamar;

        if (in_array('kamar_id', $bookingCols) && $request->filled('kamar_id')) {
            $bookingData['kamar_id'] = $request->kamar_id;
        }
        if (in_array('tanggal_masuk', $bookingCols)) $bookingData['tanggal_masuk'] = $request->tanggal_masuk ?? now()->format('Y-m-d');
        if (in_array('durasi_bulan', $bookingCols))  $bookingData['durasi_bulan'] = $request->durasi_bulan ?? 1;
        if (in_array('status', $bookingCols))        $bookingData['status'] = 'Menunggu';
        if (in_array('created_at', $bookingCols))    $bookingData['created_at'] = now();
        if (in_array('updated_at', $bookingCols))    $bookingData['updated_at'] = now();

        DB::table('bookings')->insert($bookingData);

        session(['last_booking_email' => $email]);

        return redirect()->route('sewa')
            ->with('success', 'Booking ' . $nomorKamar . ' berhasil dikirim! Status Anda saat ini: Menunggu Verifikasi.');
    }

    // ==========================================
    // PROTEKSI ROLE TERPISAH (ADMIN, PETUGAS, PENYEWA)
    // ==========================================

    private function cekAksesAdmin(): ?\Illuminate\Http\RedirectResponse
    {
        if (!session('admin_id')) {
            return redirect()->route('login', ['role' => 'Admin']);
        }

        return null;
    }

    private function cekAksesPetugas(): ?\Illuminate\Http\RedirectResponse
    {
        if (!session('petugas_id')) {
            return redirect()->route('login', ['role' => 'Petugas']);
        }

        return null;
    }

    private function cekAksesPenyewa(): ?\Illuminate\Http\RedirectResponse
    {
        if (!session('penyewa_id')) {
            return redirect()->route('login', ['role' => 'Penyewa']);
        }

        return null;
    }

    /**
     * Check whether the stored user role matches the role chosen on login.
     */
    private function matchesSelectedRole(?string $userRole, string $selectedRole): bool
    {
        $normalizedUserRole = strtolower(trim((string) $userRole));
        $normalizedSelected = strtolower(trim($selectedRole));

        if ($normalizedSelected === 'penyewa') {
            return in_array($normalizedUserRole, ['penyewa', 'calon penyewa'], true);
        }

        return $normalizedUserRole === $normalizedSelected;
    }

    /**
     * Authenticate a user by email, password, and role, then populate role-specific session data.
     */
    private function attemptRoleLogin(Request $request, string $selectedRole): ?\Illuminate\Http\RedirectResponse
    {
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');

        $user = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$user || !$this->matchesSelectedRole($user->role ?? null, $selectedRole) || !Hash::check($password, $user->password)) {
            return null;
        }

        $request->session()->regenerate();

        return match (strtolower(trim($selectedRole))) {
            'admin' => $this->loginAsAdmin($user),
            'petugas' => $this->loginAsPetugas($user),
            default => $this->loginAsPenyewa($user),
        };
    }

    private function loginAsAdmin(object $admin): \Illuminate\Http\RedirectResponse
    {
        session([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'admin_email' => $admin->email,
        ]);

        return redirect()->route('admin.dashboard');
    }

    private function loginAsPetugas(object $petugas): \Illuminate\Http\RedirectResponse
    {
        session([
            'petugas_id' => $petugas->id,
            'petugas_name' => $petugas->name,
            'petugas_email' => $petugas->email,
        ]);

        return redirect()->route('petugas.dashboard');
    }

    private function loginAsPenyewa(object $penyewa): \Illuminate\Http\RedirectResponse
    {
        session([
            'penyewa_id' => $penyewa->id,
            'penyewa_name' => $penyewa->name,
            'penyewa_email' => $penyewa->email,
            'penyewa_role' => $penyewa->role,
        ]);

        return redirect()->route('penyewa.dashboard');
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

    public function processAdminLogin(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $redirect = $this->attemptRoleLogin($request, 'Admin');

        if (!$redirect) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password Admin salah!']);
        }

        return $redirect;
    }

    public function adminLogout(): \Illuminate\Http\RedirectResponse
    {
        session()->forget(['admin_id', 'admin_name', 'admin_email']);

        return redirect()->route('login', ['role' => 'Admin']);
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

    public function processPetugasLogin(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $redirect = $this->attemptRoleLogin($request, 'Petugas');

        if (!$redirect) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password Petugas salah!']);
        }

        return $redirect;
    }

    public function petugasLogout(): \Illuminate\Http\RedirectResponse
    {
        session()->forget(['petugas_id', 'petugas_name', 'petugas_email']);

        return redirect()->route('login', ['role' => 'Petugas']);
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

    public function storePenggunaAdmin(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'no_hp'    => 'required|string|max:50',
            'role'     => 'required|in:Admin,Petugas',
            'password' => 'nullable|string|min:6',
        ]);

        $userCols      = Schema::getColumnListing('users');
        $waktuSekarang = \Carbon\Carbon::now();
        $nama          = trim($request->name);
        $email         = strtolower(trim($request->email));
        $noHp          = trim($request->no_hp);
        $role          = $request->role;

        $defaultPasswordByRole = $role === 'Admin' ? 'admin123' : 'petugas123';
        $passwordPlain         = $request->filled('password') ? $request->password : $defaultPasswordByRole;

        $insertUser = [];

        // Generate username unik otomatis jika kolom username wajib/ada di tabel users
        if (in_array('username', $userCols, true)) {
            $sumberUsername = strstr($email, '@', true) ?: $nama;
            $baseUsername   = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) $sumberUsername));
            $baseUsername   = trim((string) preg_replace('/_+/', '_', $baseUsername), '_');
            if ($baseUsername === '') {
                $baseUsername = 'user';
            }

            $kandidatUsername = $baseUsername;
            $counter = 1;
            while (DB::table('users')->where('username', $kandidatUsername)->exists()) {
                $kandidatUsername = $baseUsername . '_' . $counter;
                $counter++;
            }
            $insertUser['username'] = $kandidatUsername;
        }

        if (in_array('name', $userCols, true))        $insertUser['name'] = $nama;
        if (in_array('nama', $userCols, true))        $insertUser['nama'] = $nama;
        if (in_array('email', $userCols, true))       $insertUser['email'] = $email;
        if (in_array('password', $userCols, true))    $insertUser['password'] = Hash::make($passwordPlain);
        if (in_array('role', $userCols, true))        $insertUser['role'] = $role;
        if (in_array('nomor_kamar', $userCols, true)) $insertUser['nomor_kamar'] = null;
        if (in_array('no_hp', $userCols, true))       $insertUser['no_hp'] = $noHp;
        if (in_array('no_tlp', $userCols, true))      $insertUser['no_tlp'] = $noHp;
        if (in_array('created_at', $userCols, true))  $insertUser['created_at'] = $waktuSekarang;
        if (in_array('updated_at', $userCols, true))  $insertUser['updated_at'] = $waktuSekarang;

        DB::table('users')->insert($insertUser);

        return back()->with('success', 'Akun ' . $role . ' atas nama ' . $nama . ' berhasil ditambahkan (password awal: ' . $passwordPlain . ').');
    }

    public function updatePenggunaAdmin(Request $request, $id)
    {
        $targetUser = DB::table('users')->where('id', $id)->first();
        if (!$targetUser) {
            return back()->with('error', 'Data pengguna tidak ditemukan.');
        }

        $request->validate([
            'name'        => 'required|string|max:255',
            'no_hp'       => 'required|string|max:50',
            'role'        => 'required|in:Admin,Petugas,Penyewa',
            'nomor_kamar' => 'nullable|string|max:50',
            'password'    => 'nullable|string|min:6',
        ]);

        $userCols   = Schema::getColumnListing('users');
        $nama       = trim($request->name);
        $noHp       = trim($request->no_hp);
        $role       = $request->role;
        $nomorKamar = $role === 'Penyewa' ? trim((string) $request->nomor_kamar) : null;

        // Cek agar nomor kamar tidak bentrok dengan penyewa lain selain user yang sedang diedit
        if ($role === 'Penyewa' && !empty($nomorKamar) && in_array('nomor_kamar', $userCols, true)) {
            $kamarDipakai = DB::table('users')
                ->where('id', '!=', $id)
                ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
                ->whereRaw('LOWER(TRIM(COALESCE(nomor_kamar, ""))) = ?', [strtolower($nomorKamar)])
                ->exists();

            if ($kamarDipakai) {
                return back()->with('error', $nomorKamar . ' sudah ditempati penyewa lain.');
            }
        }

        $updateData = [];
        if (in_array('name', $userCols, true))        $updateData['name'] = $nama;
        if (in_array('nama', $userCols, true))        $updateData['nama'] = $nama;
        if (in_array('no_hp', $userCols, true))       $updateData['no_hp'] = $noHp;
        if (in_array('no_tlp', $userCols, true))      $updateData['no_tlp'] = $noHp;
        if (in_array('role', $userCols, true))        $updateData['role'] = $role;
        if (in_array('nomor_kamar', $userCols, true)) $updateData['nomor_kamar'] = $nomorKamar !== '' ? $nomorKamar : null;

        if ($request->filled('password') && in_array('password', $userCols, true)) {
            $updateData['password'] = Hash::make($request->password);
        }

        if (in_array('updated_at', $userCols, true)) {
            $updateData['updated_at'] = \Carbon\Carbon::now();
        }

        DB::table('users')->where('id', $id)->update($updateData);

        return back()->with('success', 'Data pengguna ' . $nama . ' berhasil diperbarui.');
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

        // Pastikan setiap Penyewa yang booking-nya sudah Berhasil punya catatan tagihan (default: Belum Lunas)
        if (Schema::hasTable('bookings') && Schema::hasTable('tagihans')) {
            $bookingsAcc = DB::table('bookings')
                ->whereIn('status', ['Berhasil', 'Diterima', 'Disetujui'])
                ->get();

            foreach ($bookingsAcc as $b) {
                $u = DB::table('users')
                    ->where(function ($q) use ($b) {
                        if (!empty($b->user_id)) $q->orWhere('id', $b->user_id);
                        if (!empty($b->email))   $q->orWhere('email', trim($b->email));
                        if (!empty($b->nama))    $q->orWhere('name', trim($b->nama));
                    })
                    ->whereNotIn(DB::raw('LOWER(COALESCE(role, ""))'), ['admin', 'petugas'])
                    ->orderByDesc('id')
                    ->first();

                if ($u && !DB::table('tagihans')->where('user_id', $u->id)->exists()) {
                    $tCols = Schema::getColumnListing('tagihans');
                    $tInsert = ['user_id' => $u->id];
                    if (in_array('nomor_kamar', $tCols))       $tInsert['nomor_kamar'] = $u->nomor_kamar ?: ($b->nomor_kamar ?? '-');
                    if (in_array('bulan_tagihan', $tCols))     $tInsert['bulan_tagihan'] = now()->translatedFormat('F Y');
                    if (in_array('bulan', $tCols))             $tInsert['bulan'] = now()->translatedFormat('F Y');
                    if (in_array('jumlah', $tCols))            $tInsert['jumlah'] = 1300000;
                    if (in_array('nominal', $tCols))           $tInsert['nominal'] = 1300000;
                    if (in_array('jatuh_tempo', $tCols))       $tInsert['jatuh_tempo'] = now()->addMonth()->format('Y-m-d');
                    if (in_array('metode_pembayaran', $tCols)) $tInsert['metode_pembayaran'] = 'Midtrans';
                    if (in_array('status_pembayaran', $tCols)) $tInsert['status_pembayaran'] = 'Belum Lunas';
                    if (in_array('status', $tCols))            $tInsert['status'] = 'Belum Lunas';
                    if (in_array('created_at', $tCols))        $tInsert['created_at'] = now();
                    if (in_array('updated_at', $tCols))        $tInsert['updated_at'] = now();
                    DB::table('tagihans')->insert($tInsert);
                }
            }
        }

        // Ambil data transaksi dari tabel tagihans sesuai nama kolom di admin/transaksi.blade.php
        $query = DB::table('tagihans')
            ->leftJoin('users', 'tagihans.user_id', '=', 'users.id')
            ->select(
                'tagihans.id',
                DB::raw('COALESCE(users.name, "Penyewa") as nama_penyewa'),
                DB::raw('COALESCE(users.nomor_kamar, tagihans.nomor_kamar, "-") as nomor_kamar'),
                'tagihans.bulan_tagihan',
                'tagihans.jumlah',
                'tagihans.metode_pembayaran',
                'tagihans.status_pembayaran'
            )
            ->orderByDesc('tagihans.id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                  ->orWhere('users.nomor_kamar', 'like', "%{$search}%")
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

       $bookings = \Illuminate\Support\Facades\DB::table('bookings')
    ->orderBy('id', 'desc')
    ->get();

        return view('admin.booking', compact('bookings'));
    }

public function approveBooking($id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        if (!$booking) {
            return back()->with('error', 'Data booking tidak ditemukan.');
        }

        // 1. Ambil nomor kamar pilihan penyewa; jika kosong/bukan format "Kamar X", carikan kamar kosong (1-13)
        $nomorKamar = trim($booking->nomor_kamar ?? '');
        if (empty($nomorKamar) || $nomorKamar === '-' || !preg_match('/^Kamar\s+\d+$/i', $nomorKamar)) {
            $kamarTerpakai = DB::table('users')
                ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
                ->whereNotNull('nomor_kamar')
                ->where('nomor_kamar', '!=', '')
                ->pluck('nomor_kamar')
                ->map(fn($k) => strtolower(trim($k)))
                ->toArray();

            $nomorKamar = null;
            for ($i = 1; $i <= 13; $i++) {
                $kandidat = 'Kamar ' . $i;
                if (!in_array(strtolower($kandidat), $kamarTerpakai, true)) {
                    $nomorKamar = $kandidat;
                    break;
                }
            }
            $nomorKamar = $nomorKamar ?? 'Kamar 1';
        }

        $waktuSekarang = \Carbon\Carbon::now();

        // 2. Update status booking menjadi Berhasil + pastikan nomor_kamar tersimpan
        $bookingCols = Schema::getColumnListing('bookings');
        $updateBooking = ['status' => 'Berhasil'];
        if (in_array('nomor_kamar', $bookingCols, true)) {
            $updateBooking['nomor_kamar'] = $nomorKamar;
        }
        if (in_array('updated_at', $bookingCols, true)) {
            $updateBooking['updated_at'] = $waktuSekarang;
        }
        DB::table('bookings')->where('id', $id)->update($updateBooking);

        // 3. Cari akun user yang bersangkutan (cocokkan user_id, email, atau nama)
        $emailBooking = strtolower(trim($booking->email ?? ''));
        $namaBooking = trim($booking->nama ?? $booking->name ?? 'Penyewa');
        $noHpBooking = trim($booking->no_hp ?? $booking->no_tlp ?? $booking->nomor_telepon ?? '-');

        $user = DB::table('users')
            ->where(function ($q) use ($booking, $emailBooking, $namaBooking) {
                if (!empty($booking->user_id)) {
                    $q->orWhere('id', $booking->user_id);
                }
                if ($emailBooking !== '') {
                    $q->orWhereRaw('LOWER(TRIM(email)) = ?', [$emailBooking]);
                }
                if ($namaBooking !== '' && $namaBooking !== 'Penyewa') {
                    $q->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower($namaBooking)]);
                }
            })
            ->whereNotIn(DB::raw('LOWER(COALESCE(role, ""))'), ['admin', 'petugas'])
            ->orderByDesc('id')
            ->first();

        $userId = null;
        $defaultPassword = 'password';

        if ($user) {
            $userId = $user->id;
            $userCols = Schema::getColumnListing('users');
            $updateUser = [
                'role' => 'Penyewa',
                'nomor_kamar' => $nomorKamar,
            ];
            if (in_array('no_hp', $userCols, true) && (empty($user->no_hp) || $user->no_hp === '-') && $noHpBooking !== '-') {
                $updateUser['no_hp'] = $noHpBooking;
            }
            if (in_array('updated_at', $userCols, true)) {
                $updateUser['updated_at'] = $waktuSekarang;
            }

            DB::table('users')->where('id', $user->id)->update($updateUser);
        } elseif ($emailBooking !== '') {
            $userCols = Schema::getColumnListing('users');
            $insertUser = [];

            if (in_array('username', $userCols, true)) {
                $sumberUsername = $emailBooking !== '' ? strstr($emailBooking, '@', true) : $namaBooking;
                $baseUsername = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) $sumberUsername));
                $baseUsername = trim((string) preg_replace('/_+/', '_', $baseUsername), '_');
                if ($baseUsername === '') {
                    $baseUsername = 'penyewa';
                }
                $kandidatUsername = $baseUsername;
                $counter = 1;
                while (DB::table('users')->where('username', $kandidatUsername)->exists()) {
                    $kandidatUsername = $baseUsername . '_' . $counter;
                    $counter++;
                }
                $insertUser['username'] = $kandidatUsername;
            }

            if (in_array('name', $userCols, true))        $insertUser['name'] = $namaBooking;
            if (in_array('nama', $userCols, true))        $insertUser['nama'] = $namaBooking;
            if (in_array('email', $userCols, true))       $insertUser['email'] = $emailBooking;
            if (in_array('password', $userCols, true))    $insertUser['password'] = Hash::make($defaultPassword);
            if (in_array('role', $userCols, true))        $insertUser['role'] = 'Penyewa';
            if (in_array('nomor_kamar', $userCols, true)) $insertUser['nomor_kamar'] = $nomorKamar;
            if (in_array('no_hp', $userCols, true))       $insertUser['no_hp'] = $noHpBooking;
            if (in_array('no_tlp', $userCols, true))      $insertUser['no_tlp'] = $noHpBooking;
            if (in_array('created_at', $userCols, true))  $insertUser['created_at'] = $waktuSekarang;
            if (in_array('updated_at', $userCols, true))  $insertUser['updated_at'] = $waktuSekarang;
            $userId = DB::table('users')->insertGetId($insertUser);
        }

        if ($userId && in_array('user_id', $bookingCols, true)) {
            $syncBooking = ['user_id' => $userId];
            if (in_array('updated_at', $bookingCols, true)) {
                $syncBooking['updated_at'] = $waktuSekarang;
            }
            DB::table('bookings')->where('id', $id)->update($syncBooking);
        }

        // 4. Otomatis buatkan tagihan awal di tabel tagihans jika belum ada
        if ($userId && Schema::hasTable('tagihans')) {
            $sudahAdaTagihan = DB::table('tagihans')->where('user_id', $userId)->exists();
            if (!$sudahAdaTagihan) {
                $tCols = Schema::getColumnListing('tagihans');
                $tInsert = ['user_id' => $userId];
                $bulanLabel = $waktuSekarang->copy()->locale('id')->translatedFormat('F Y');
                $jatuhTempo = $waktuSekarang->copy()->addMonth()->format('Y-m-d');

                if (in_array('nomor_kamar', $tCols, true))       $tInsert['nomor_kamar'] = $nomorKamar;
                if (in_array('bulan_tagihan', $tCols, true))     $tInsert['bulan_tagihan'] = $bulanLabel;
                if (in_array('bulan', $tCols, true))             $tInsert['bulan'] = $bulanLabel;
                if (in_array('jumlah', $tCols, true))            $tInsert['jumlah'] = 1300000;
                if (in_array('nominal', $tCols, true))           $tInsert['nominal'] = 1300000;
                if (in_array('jatuh_tempo', $tCols, true))       $tInsert['jatuh_tempo'] = $jatuhTempo;
                if (in_array('metode_pembayaran', $tCols, true)) $tInsert['metode_pembayaran'] = 'Midtrans';
                if (in_array('status_pembayaran', $tCols, true)) $tInsert['status_pembayaran'] = 'Belum Lunas';
                if (in_array('status', $tCols, true))            $tInsert['status'] = 'Belum Lunas';
                if (in_array('created_at', $tCols, true))        $tInsert['created_at'] = $waktuSekarang;
                if (in_array('updated_at', $tCols, true))        $tInsert['updated_at'] = $waktuSekarang;
                DB::table('tagihans')->insert($tInsert);
            }
        }

        $pesanSukses = 'Booking berhasil di-ACC untuk ' . $nomorKamar . '.';
        if (!$user && $emailBooking !== '') {
            $pesanSukses .= ' Akun penyewa telah dibuat (' . $emailBooking . ') dengan password awal: ' . $defaultPassword;
        }

        return back()->with('success', $pesanSukses);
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
        $userId = session('penyewa_id') ?? session('user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = DB::table('users')->where('id', $userId)->first();

        $request->validate([
            'kategori' => 'required|string|max:120',
            'kategori_lainnya' => 'nullable|required_if:kategori,Lainnya|string|max:120',
            'deskripsi' => 'required|string',
        ]);

        $masterKost = $this->loadMasterKostData();
        $daftarKategori = $masterKost['kategori_kerusakan'] ?? [];

        $kategoriInput = trim((string) $request->kategori);
        $kategoriLainnyaInput = trim((string) $request->kategori_lainnya);

        if (strcasecmp($kategoriInput, 'Lainnya') === 0) {
            $kategoriFinal = $kategoriLainnyaInput !== ''
                ? 'Lainnya: ' . $kategoriLainnyaInput
                : 'Lainnya';
            $prioritasFinal = 'Sedang';
        } else {
            $kategoriCocok = collect($daftarKategori)->first(
                fn($item) => strcasecmp(trim((string) ($item['nama'] ?? '')), $kategoriInput) === 0
            );

            $kategoriFinal = $kategoriCocok['nama'] ?? $kategoriInput;
            $prioritasFinal = $kategoriCocok['prioritas_default'] ?? 'Sedang';
        }

        // Ambil lokasi dari input lokasi / nomor_kamar / data user agar tidak pernah NULL
        $lokasi = $request->lokasi
            ?? $request->nomor_kamar
            ?? ($user->nomor_kamar ?? '-');

        $fotoPath = null;
        if ($request->hasFile('foto_kerusakan')) {
            $fotoPath = $request->file('foto_kerusakan')->store('pengaduan', 'public');
        } elseif ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('pengaduan', 'public');
        }

        $cols = Schema::getColumnListing('pengaduans');
        $insert = [
            'user_id' => $userId,
            'kategori' => $kategoriFinal,
            'lokasi' => $lokasi,
            'deskripsi' => $request->deskripsi,
            'status' => 'Belum diperbaiki',
        ];

        if (in_array('nomor_kamar', $cols))    $insert['nomor_kamar'] = $lokasi;
        if (in_array('prioritas', $cols))      $insert['prioritas'] = $prioritasFinal;
        if (in_array('foto_kerusakan', $cols)) $insert['foto_kerusakan'] = $fotoPath;
        if (in_array('created_at', $cols))     $insert['created_at'] = now();
        if (in_array('updated_at', $cols))     $insert['updated_at'] = now();

        DB::table('pengaduans')->insert($insert);

        return redirect('/pengaduan?tab=update')
            ->with('success', 'Pengaduan berhasil dikirim dan sedang menunggu penanganan petugas.');
    }

    // ==========================================
    // AUTENTIKASI GOOGLE OAUTH (KHUSUS PENYEWA / LANDING PAGE)
    // ==========================================

    public function showLogin(Request $request)
    {
        $requestedRole = $request->query('role');
        $allowedRoles = ['Penyewa', 'Petugas', 'Admin'];
        $selectedRole = in_array($requestedRole, $allowedRoles, true) ? $requestedRole : 'Penyewa';

        if (!$requestedRole && session('penyewa_id')) {
            return redirect()->route('penyewa.dashboard');
        }

        return view('auth.login', compact('selectedRole'));
    }

    /**
     * Process unified email/password login with role routing (Admin, Petugas, Penyewa).
     */
    public function processLogin(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:Admin,Petugas,Penyewa',
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'role.required' => 'Silakan pilih peran terlebih dahulu.',
            'role.in' => 'Peran yang dipilih tidak valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $redirect = $this->attemptRoleLogin($request, $validated['role']);

        if (!$redirect) {
            return back()
                ->withInput($request->only('email', 'role'))
                ->withErrors(['email' => 'Email, password, atau peran yang dipilih salah!']);
        }

        return $redirect;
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

        return redirect()->route('home');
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

        $dataMaster = $this->loadMasterKostData();
        $kamarSumber = $this->getKamarFromDbOrDefault($dataMaster['kamar']);
        $terpakaiMap = $this->getKamarTerpakaiMap();

        $kamarList = array_map(function ($room) use ($terpakaiMap) {
            $key = strtolower(trim((string) ($room['nomor_kamar'] ?? '')));
            $statusKamar = $room['status'] ?? 'Tersedia';
            $statusEfektif = $statusKamar;
            $keteranganStatus = 'Kosong & Siap Disewa';

            if (isset($terpakaiMap[$key])) {
                $statusEfektif = 'Terisi';
                $keteranganStatus = $terpakaiMap[$key];
            } elseif (strtolower($statusKamar) === 'perbaikan') {
                $keteranganStatus = 'Dalam Perbaikan';
            } elseif (strtolower($statusKamar) === 'nonaktif') {
                $keteranganStatus = 'Tidak Tersedia / Ditutup';
            }

            $room['status_efektif'] = $statusEfektif;
            $room['keterangan_status'] = $keteranganStatus;
            return $room;
        }, $kamarSumber);

        $fasilitasList = $dataMaster['fasilitas'];
        $kategoriKerusakanList = $dataMaster['kategori_kerusakan'];

        return view('admin.dashboard', compact(
            'totalPengguna',
            'totalPengaduan',
            'totalKerusakan',
            'kamarTersedia',
            'totalTransaksi',
            'pengaduanTerbaru',
            'kategoriCounts',
            'fasilitasList',
            'kategoriKerusakanList',
            'kamarList'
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
        $userId = session('penyewa_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = \App\Models\User::findOrFail($userId);
        $bookingTerakhir = $user
            ? DB::table('bookings')->where('email', $user->email)->orderByDesc('id')->first()
            : null;

        $sudahPenyewa = $user && $user->role === 'Penyewa' && !empty($user->nomor_kamar);

        if (!$sudahPenyewa) {
            $pengaduanSaya = collect();
            $tagihan = collect();
            $pengumumans = collect();

            return view('penyewa.dashboard', compact(
                'user',
                'sudahPenyewa',
                'bookingTerakhir',
                'pengaduanSaya',
                'tagihan',
                'pengumumans'
            ));
        }

        $pengaduanSaya = DB::table('pengaduans')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        $tagihan = DB::table('tagihans')
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->get();

        $pengumumans = collect();
        if (Schema::hasTable('pengumumans')) {
            $queryPengumuman = DB::table('pengumumans');

            if (Schema::hasColumn('pengumumans', 'user_id')) {
                $queryPengumuman->where(function ($query) use ($userId) {
                    $query->whereNull('user_id')
                          ->orWhere('user_id', $userId);
                });
            }

            $pengumumans = $queryPengumuman->orderByDesc('id')->get();
        }

        return view('penyewa.dashboard', compact(
            'user',
            'sudahPenyewa',
            'bookingTerakhir',
            'pengaduanSaya',
            'tagihan',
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

        if (!$user) {
            return redirect()->route('login');
        }

        // Otomatis sinkronkan status Penyewa jika booking atas nama/email user ini sudah di-ACC
        $bookingAcc = Schema::hasTable('bookings')
            ? DB::table('bookings')
                ->where(function ($q) use ($user) {
                    $q->where('email', $user->email)
                      ->orWhere('nama', $user->name);
                })
                ->whereIn('status', ['Berhasil', 'Diterima', 'Disetujui'])
                ->orderByDesc('id')
                ->first()
            : null;

        if (strtolower(trim($user->role ?? '')) !== 'penyewa' && $bookingAcc) {
            DB::table('users')->where('id', $userId)->update([
                'role' => 'Penyewa',
                'nomor_kamar' => $user->nomor_kamar ?: ($bookingAcc->nomor_kamar ?? 'Kamar 1'),
            ]);
            $user = DB::table('users')->where('id', $userId)->first();
        }

        if (strtolower(trim($user->role ?? '')) !== 'penyewa') {
            return redirect()->route('penyewa.dashboard');
        }

        // Cek apakah user ini sudah punya data di tabel tagihans
        $riwayatTagihan = DB::table('tagihans')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        // Jika masih kosong (belum dibuat saat ACC booking), buatkan tagihan awal otomatis
        if ($riwayatTagihan->isEmpty() && Schema::hasTable('tagihans')) {
            $cols = Schema::getColumnListing('tagihans');
            $insert = ['user_id' => $userId];

            if (in_array('nomor_kamar', $cols))       $insert['nomor_kamar'] = $user->nomor_kamar ?? ($bookingAcc->nomor_kamar ?? 'Kamar 1');
            if (in_array('bulan_tagihan', $cols))     $insert['bulan_tagihan'] = now()->translatedFormat('F Y');
            if (in_array('bulan', $cols))             $insert['bulan'] = now()->translatedFormat('F Y');
            if (in_array('jumlah', $cols))            $insert['jumlah'] = 1300000;
            if (in_array('nominal', $cols))           $insert['nominal'] = 1300000;
            if (in_array('jatuh_tempo', $cols))       $insert['jatuh_tempo'] = now()->addMonth()->format('Y-m-d');
            if (in_array('metode_pembayaran', $cols)) $insert['metode_pembayaran'] = 'Midtrans';
            if (in_array('status_pembayaran', $cols)) $insert['status_pembayaran'] = 'Belum Lunas';
            if (in_array('status', $cols))            $insert['status'] = 'Belum Lunas';
            if (in_array('created_at', $cols))        $insert['created_at'] = now();
            if (in_array('updated_at', $cols))        $insert['updated_at'] = now();

            DB::table('tagihans')->insert($insert);

            $riwayatTagihan = DB::table('tagihans')
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->get();
        }

        // Prioritaskan tagihan yang Belum Lunas; jika semua sudah Lunas, tampilkan tagihan terakhir
        $tagihanAktif = $riwayatTagihan->first(function ($item) {
            $st = $item->status_pembayaran ?? $item->status ?? 'Belum Lunas';
            return $st !== 'Lunas';
        }) ?? $riwayatTagihan->first();

        return view('penyewa.tagihan', compact('user', 'tagihanAktif', 'riwayatTagihan'));
    }


    public function buatTagihanBulanDepan()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $user = DB::table('users')->where('id', $userId)->first();
        $cols = Schema::getColumnListing('tagihans');

        // Cek apakah masih ada tagihan yang Belum Lunas
        $masihBelumLunas = DB::table('tagihans')
            ->where('user_id', $userId)
            ->when(in_array('status_pembayaran', $cols), fn($q) => $q->where('status_pembayaran', '!=', 'Lunas'))
            ->when(!in_array('status_pembayaran', $cols) && in_array('status', $cols), fn($q) => $q->where('status', '!=', 'Lunas'))
            ->exists();

        if ($masihBelumLunas) {
            return back()->with('error_msg', 'Selesaikan pembayaran tagihan aktif terlebih dahulu sebelum membuat tagihan bulan berikutnya.');
        }

        $jumlahTagihan = DB::table('tagihans')->where('user_id', $userId)->count();
        $bulanDepan = now()->addMonths($jumlahTagihan);

        $insert = ['user_id' => $userId];
        if (in_array('nomor_kamar', $cols))       $insert['nomor_kamar'] = $user->nomor_kamar ?? 'Kamar 1';
        if (in_array('bulan_tagihan', $cols))     $insert['bulan_tagihan'] = $bulanDepan->translatedFormat('F Y');
        if (in_array('bulan', $cols))             $insert['bulan'] = $bulanDepan->translatedFormat('F Y');
        if (in_array('jumlah', $cols))            $insert['jumlah'] = 1300000;
        if (in_array('nominal', $cols))           $insert['nominal'] = 1300000;
        if (in_array('jatuh_tempo', $cols))       $insert['jatuh_tempo'] = $bulanDepan->copy()->addMonth()->format('Y-m-d');
        if (in_array('metode_pembayaran', $cols)) $insert['metode_pembayaran'] = 'Midtrans';
        if (in_array('status_pembayaran', $cols)) $insert['status_pembayaran'] = 'Belum Lunas';
        if (in_array('status', $cols))            $insert['status'] = 'Belum Lunas';
        if (in_array('created_at', $cols))        $insert['created_at'] = now();
        if (in_array('updated_at', $cols))        $insert['updated_at'] = now();

        DB::table('tagihans')->insert($insert);

        return back()->with('success', 'Tagihan sewa bulan ' . $bulanDepan->translatedFormat('F Y') . ' berhasil dibuat! Silakan bayar via Midtrans.');
    }

    public function penyewaPesanPengumuman()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $user = DB::table('users')->where('id', $userId)->first();

        $pengumumans = collect();
        if (Schema::hasTable('pengumumans')) {
            $queryPengumuman = DB::table('pengumumans');

            if (Schema::hasColumn('pengumumans', 'user_id')) {
                $queryPengumuman->where(function ($query) use ($userId) {
                    $query->whereNull('user_id')
                          ->orWhere('user_id', $userId);
                });
            }

            $pengumumans = $queryPengumuman->orderByDesc('id')->get();
        }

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
            } elseif (Schema::hasColumn('pesans', 'user_id')) {
                $query->where('pesans.user_id', $userId);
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
                $petugas = DB::table('users')->whereRaw('LOWER(role) = ?', ['petugas'])->first()
                    ?? DB::table('users')->whereRaw('LOWER(role) = ?', ['admin'])->first();
                $data['penerima_id'] = $petugas->id ?? 1;
            }
            if (Schema::hasColumn('pesans', 'user_id')) {
                $data['user_id'] = $user->id;
            }
            if (Schema::hasColumn('pesans', 'subjek')) {
                $data['subjek'] = 'Pesan dari ' . $user->name . ' (' . ($user->nomor_kamar ?? 'Kamar 1') . ')';
            }
            if (Schema::hasColumn('pesans', 'nama')) {
                $data['nama'] = $user->name . ' (' . ($user->nomor_kamar ?? 'Kamar 1') . ')';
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
            ->leftJoin('users', 'pengaduans.user_id', '=', 'users.id')
            ->select(
                'pengaduans.*',
                DB::raw('COALESCE(users.name, "Penyewa") as pelapor'),
                DB::raw('COALESCE(users.nomor_kamar, "-") as nomor_kamar')
            )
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
            ->leftJoin('users', 'pengaduans.user_id', '=', 'users.id')
            ->select(
                'pengaduans.*',
                DB::raw('COALESCE(users.name, "Penyewa") as pelapor'),
                DB::raw('COALESCE(users.nomor_kamar, "-") as nomor_kamar')
            )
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

        // Kumpulkan ID user yang pernah kirim/terima chat di tabel pesans agar tidak ada pesan terlewat
        $chatUserIds = [];
        if (Schema::hasTable('pesans')) {
            if (Schema::hasColumn('pesans', 'pengirim_id')) {
                $chatUserIds = array_merge($chatUserIds, DB::table('pesans')->whereNotNull('pengirim_id')->pluck('pengirim_id')->toArray());
            }
            if (Schema::hasColumn('pesans', 'penerima_id')) {
                $chatUserIds = array_merge($chatUserIds, DB::table('pesans')->whereNotNull('penerima_id')->pluck('penerima_id')->toArray());
            }
            if (Schema::hasColumn('pesans', 'user_id')) {
                $chatUserIds = array_merge($chatUserIds, DB::table('pesans')->whereNotNull('user_id')->pluck('user_id')->toArray());
            }
            $chatUserIds = array_unique($chatUserIds);
        }

        // Ambil semua Penyewa (termasuk yang role-nya belum ter-update tapi sudah pernah chat)
        $daftarPenyewa = DB::table('users')
            ->where(function ($q) use ($chatUserIds) {
                $q->whereRaw('LOWER(role) = ?', ['penyewa']);
                if (!empty($chatUserIds)) {
                    $q->orWhere(function ($sub) use ($chatUserIds) {
                        $sub->whereIn('id', $chatUserIds)
                            ->whereNotIn(DB::raw('LOWER(COALESCE(role, ""))'), ['petugas', 'admin']);
                    });
                }
            })
            ->orderByDesc('id')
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

            $query->where(function ($q) use ($activePenyewa) {
                if (Schema::hasColumn('pesans', 'pengirim_id')) {
                    $q->orWhere('pesans.pengirim_id', $activePenyewa->id);
                }
                if (Schema::hasColumn('pesans', 'penerima_id')) {
                    $q->orWhere('pesans.penerima_id', $activePenyewa->id);
                }
                if (Schema::hasColumn('pesans', 'user_id')) {
                    $q->orWhere('pesans.user_id', $activePenyewa->id);
                }
            });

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
            if (Schema::hasColumn('pesans', 'user_id')) {
                $data['user_id'] = $request->penerima_id;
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

   public function createMidtransToken($id)
    {
        $userId = session('penyewa_id');
        if (!$userId) {
            return response()->json(['message' => 'Sesi login telah habis, silakan login ulang.'], 401);
        }

        $user = \App\Models\User::findOrFail($userId);
        $tagihan = \Illuminate\Support\Facades\DB::table('tagihans')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$tagihan) {
            return response()->json(['message' => 'Data tagihan tidak ditemukan.'], 404);
        }

        $nominal = (int) ($tagihan->nominal ?? $tagihan->jumlah ?? $tagihan->total ?? 0);
        if ($nominal <= 0) {
            return response()->json(['message' => 'Nominal tagihan tidak valid (0).'], 400);
        }

        $orderId = 'INV-' . $tagihan->id . '-' . time();
        $serverKey = config('services.midtrans.server_key');
        $isProduction = filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);

        $snapUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $response = \Illuminate\Support\Facades\Http::withBasicAuth($serverKey, '')
            ->withoutVerifying()
            ->acceptJson()
            ->post($snapUrl, [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $nominal,
                ],
                'customer_details' => [
                    'first_name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->no_hp ?? '08123456789',
                ],
                'item_details' => [[
                    'id' => 'SEWA-' . $tagihan->id,
                    'price' => $nominal,
                    'quantity' => 1,
                    'name' => 'Sewa Kost ' . ($tagihan->bulan ?? $tagihan->bulan_tagihan ?? 'Bulanan'),
                ]],
            ]);

        if ($response->failed()) {
            return response()->json([
                'message' => 'Midtrans Error: ' . ($response->json('error_messages.0') ?? 'Periksa Server Key di .env'),
            ], 500);
        }

        return response()->json([
            'snap_token' => $response->json('token'),
        ]);
    }

    public function confirmMidtransPayment(Request $request, $id)
    {
        $userId = session('penyewa_id') ?? session('user_id');
        if (!$userId) {
            return response()->json(['message' => 'Sesi login habis.'], 401);
        }

        $cols = \Illuminate\Support\Facades\Schema::getColumnListing('tagihans');
        $update = [];

        if (in_array('status_pembayaran', $cols)) $update['status_pembayaran'] = 'Lunas';
        if (in_array('status', $cols))            $update['status'] = 'Lunas';
        if (in_array('metode_pembayaran', $cols)) $update['metode_pembayaran'] = strtoupper($request->payment_type ?? 'MIDTRANS');
        if (in_array('tanggal_bayar', $cols))     $update['tanggal_bayar'] = now();
        if (in_array('updated_at', $cols))        $update['updated_at'] = now();

        \Illuminate\Support\Facades\DB::table('tagihans')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->update($update);

        return response()->json(['status' => 'ok']);
    }
    // =========================================================================
    // 1. ACC BOOKING OLEH ADMIN (Diterima jadi Penyewa -> Otomatis Buat Tagihan Belum Lunas)
    // =========================================================================
    public function accBooking($id)
    {
        $booking = \App\Models\Booking::findOrFail($id);

        // Update status booking menjadi Diterima (artinya ACC jadi penyewa, BUKAN Lunas bayar)
        $booking->update(['status' => 'Diterima']);

        // Cari akun user berdasarkan email atau user_id
        $user = \App\Models\User::where('email', $booking->email ?? '')
            ->orWhere('id', $booking->user_id ?? 0)
            ->first();

        if ($user) {
            // Update role user jadi penyewa & nomor kamarnya jika kolom tersedia
            $userCols = \Illuminate\Support\Facades\Schema::getColumnListing('users');
            $userData = ['role' => 'penyewa'];
            if (in_array('nomor_kamar', $userCols) && !empty($booking->nomor_kamar)) {
                $userData['nomor_kamar'] = $booking->nomor_kamar;
            }
            $user->update($userData);

            // Otomatis buat tagihan 'Belum Lunas' di tabel tagihans (deteksi kolom otomatis)
            if (\Illuminate\Support\Facades\Schema::hasTable('tagihans')) {
                $sudahAda = \Illuminate\Support\Facades\DB::table('tagihans')
                    ->where('user_id', $user->id)
                    ->where('status', '!=', 'Lunas')
                    ->exists();

                if (!$sudahAda) {
                    $kamar = \App\Models\Kamar::where('nomor_kamar', $booking->nomor_kamar ?? '')
                        ->orWhere('id', $booking->kamar_id ?? 0)
                        ->first();

                    $harga = $kamar->harga ?? $booking->total_harga ?? $booking->harga ?? 1300000;
                    $durasi = max(1, (int) ($booking->durasi_bulan ?? $booking->durasi ?? 1));
                    $total = $harga * $durasi;
                    $tglMasuk = \Carbon\Carbon::parse($booking->tanggal_masuk ?? now());

                    $cols = \Illuminate\Support\Facades\Schema::getColumnListing('tagihans');
                    $insert = [];

                    if (in_array('user_id', $cols))       $insert['user_id'] = $user->id;
                    if (in_array('booking_id', $cols))    $insert['booking_id'] = $booking->id;
                    if (in_array('kamar_id', $cols))      $insert['kamar_id'] = $kamar->id ?? ($booking->kamar_id ?? null);
                    if (in_array('nomor_kamar', $cols))   $insert['nomor_kamar'] = $booking->nomor_kamar ?? ($kamar->nomor_kamar ?? '-');
                    if (in_array('bulan', $cols))         $insert['bulan'] = $tglMasuk->translatedFormat('F Y');
                    if (in_array('bulan_tagihan', $cols)) $insert['bulan_tagihan'] = $tglMasuk->translatedFormat('F Y');
                    if (in_array('nominal', $cols))       $insert['nominal'] = $total;
                    if (in_array('jumlah', $cols))        $insert['jumlah'] = $total;
                    if (in_array('total', $cols))         $insert['total'] = $total;
                    if (in_array('jatuh_tempo', $cols))   $insert['jatuh_tempo'] = $tglMasuk->copy()->addDays(3)->format('Y-m-d');
                    if (in_array('status', $cols))        $insert['status'] = 'Belum Lunas';
                    if (in_array('created_at', $cols))    $insert['created_at'] = now();
                    if (in_array('updated_at', $cols))    $insert['updated_at'] = now();

                    \Illuminate\Support\Facades\DB::table('tagihans')->insert($insert);
                }
            }
        }

        return back()->with('success', 'Penyewa berhasil di-ACC! Tagihan pembayaran otomatis terkirim ke dashboard penyewa.');
    }

    public function destroyPengguna($id)
    {
        $user = \App\Models\User::findOrFail($id);

        if (session('admin_id') == $user->id || session('penyewa_id') == $user->id) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang digunakan login.');
        }

        // 1. Jika pengguna menempati kamar, kembalikan status kamar menjadi Tersedia
        if (!empty($user->nomor_kamar) && \Illuminate\Support\Facades\Schema::hasTable('kamars')) {
            $kamarCols = \Illuminate\Support\Facades\Schema::getColumnListing('kamars');
            if (in_array('status', $kamarCols)) {
                \Illuminate\Support\Facades\DB::table('kamars')
                    ->where('nomor_kamar', $user->nomor_kamar)
                    ->update(['status' => 'Tersedia']);
            }
        }

        // 2. Hapus tagihan (jika ada)
        if (\Illuminate\Support\Facades\Schema::hasTable('tagihans')) {
            $tagihanCols = \Illuminate\Support\Facades\Schema::getColumnListing('tagihans');
            if (in_array('user_id', $tagihanCols)) {
                \Illuminate\Support\Facades\DB::table('tagihans')->where('user_id', $user->id)->delete();
            }
        }

        // 3. Hapus bookings (deteksi otomatis apakah pakai user_id atau email)
        if (\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
            $bookingCols = \Illuminate\Support\Facades\Schema::getColumnListing('bookings');
            \Illuminate\Support\Facades\DB::table('bookings')->where(function ($q) use ($bookingCols, $user) {
                if (in_array('user_id', $bookingCols)) {
                    $q->orWhere('user_id', $user->id);
                }
                if (in_array('email', $bookingCols) && !empty($user->email)) {
                    $q->orWhere('email', $user->email);
                }
            })->delete();
        }

        // 4. Hapus pengaduan (jika ada)
        if (\Illuminate\Support\Facades\Schema::hasTable('pengaduans')) {
            $pengaduanCols = \Illuminate\Support\Facades\Schema::getColumnListing('pengaduans');
            if (in_array('user_id', $pengaduanCols)) {
                \Illuminate\Support\Facades\DB::table('pengaduans')->where('user_id', $user->id)->delete();
            }
        }

        // 5. Hapus pesan (jika ada)
        if (\Illuminate\Support\Facades\Schema::hasTable('pesans')) {
            $pesanCols = \Illuminate\Support\Facades\Schema::getColumnListing('pesans');
            if (in_array('user_id', $pesanCols)) {
                \Illuminate\Support\Facades\DB::table('pesans')->where('user_id', $user->id)->delete();
            }
        }

        // 6. Hapus akun pengguna
        $user->delete();

        return back()->with('success', 'Data pengguna dan seluruh riwayat booking/tagihannya berhasil dihapus.');
    }
    public function tagihanPenyewa()
    {
        $userId = session('penyewa_id') ?? session('user_id');
        if (!$userId) {
            return redirect()->route('login')->with('error_msg', 'Silakan login terlebih dahulu.');
        }

        $user = \App\Models\User::find($userId);

        $riwayatTagihan = \Illuminate\Support\Facades\DB::table('tagihans')
            ->where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->get();

        // Ambil tagihan yang Belum Lunas terlebih dahulu; jika semua Lunas, ambil tagihan terakhir
        $tagihanAktif = $riwayatTagihan->first(function ($item) {
            $st = $item->status_pembayaran ?? $item->status ?? 'Belum Lunas';
            return $st !== 'Lunas';
        }) ?? $riwayatTagihan->first();

        return view('penyewa.tagihan', compact('user', 'tagihanAktif', 'riwayatTagihan'));
    }

    public function booking()
    {
        $kamarUser = DB::table('users')
            ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
            ->whereNotNull('nomor_kamar')
            ->where('nomor_kamar', '!=', '')
            ->pluck('nomor_kamar')
            ->toArray();

        $kamarBooking = Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'nomor_kamar')
            ? DB::table('bookings')
                ->whereIn('status', ['Berhasil', 'Diterima', 'Disetujui', 'Menunggu', 'Pending'])
                ->whereNotNull('nomor_kamar')
                ->where('nomor_kamar', '!=', '')
                ->pluck('nomor_kamar')
                ->toArray()
            : [];

        $kamarTerpakai = array_unique(array_merge($kamarUser, $kamarBooking));

        return view('booking', compact('kamarTerpakai'));
    }
   public function updateStatusPembayaran(Request $request, $id)
    {
        $cols = Schema::getColumnListing('tagihans');
        $update = [];

        if (in_array('status_pembayaran', $cols)) $update['status_pembayaran'] = 'Lunas';
        if (in_array('status', $cols))            $update['status'] = 'Lunas';
        if (in_array('metode_pembayaran', $cols) && $request->filled('metode')) {
            $update['metode_pembayaran'] = $request->metode;
        }
        if (in_array('tanggal_bayar', $cols))     $update['tanggal_bayar'] = now();
        if (in_array('updated_at', $cols))        $update['updated_at'] = now();

        DB::table('tagihans')->where('id', $id)->update($update);

        return response()->json(['success' => true, 'status' => 'Lunas']);
    }
   public function pengaduanCek(Request $request)
    {
        $userId = session('penyewa_id') ?? session('user_id');
        if (!$userId) {
            return redirect()->route('login')->withErrors([
                'email' => 'Silakan login terlebih dahulu untuk mengakses halaman pengaduan.',
            ]);
        }

        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user || strtolower(trim($user->role ?? '')) !== 'penyewa') {
            return redirect()->route('sewa')
                ->with('info', 'Fitur pengaduan hanya dapat diakses setelah pengajuan sewa Anda di-ACC Admin.');
        }

        $tab = $request->query('tab', 'form');

        $riwayatPengaduan = Schema::hasTable('pengaduans')
            ? DB::table('pengaduans')
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->get()
            : collect();

        $pengaduans = $riwayatPengaduan;

        return view('penyewa.pengaduan', compact('user', 'tab', 'riwayatPengaduan', 'pengaduans'));
    }

    public function adminPengumuman()
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $pengumumans = Schema::hasTable('pengumumans')
            ? DB::table('pengumumans')
                ->leftJoin('users', 'pengumumans.user_id', '=', 'users.id')
                ->select(
                    'pengumumans.*',
                    'users.name as nama_penerima',
                    'users.nomor_kamar as kamar_penerima'
                )
                ->orderByDesc('pengumumans.id')
                ->get()
            : collect();

        $daftarPenyewa = DB::table('users')
            ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
            ->orderBy('nomor_kamar')
            ->get();

        return \Illuminate\Support\Facades\View::file(
            resource_path('views/admin/pesan.pengumuman.blade.php'),
            compact('pengumumans', 'daftarPenyewa')
        );
    }

    public function storePengumuman(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $request->validate([
            'target_tipe' => 'required|in:umum,personal',
            'user_id' => 'required_if:target_tipe,personal|nullable|integer',
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'kategori' => 'required|string',
        ]);

        $targetUserId = ($request->target_tipe === 'personal') ? (int) $request->user_id : null;

        DB::table('pengumumans')->insert([
            'user_id' => $targetUserId,
            'judul' => $request->judul,
            'isi' => $request->isi,
            'kategori' => $targetUserId ? 'Pesan Pribadi' : $request->kategori,
            'dibuat_oleh' => session('admin_name') ?? session('user_name') ?? 'Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pesanSukses = $targetUserId
            ? 'Pesan khusus berhasil dikirim ke penyewa yang dipilih!'
            : 'Pengumuman umum berhasil dipublikasikan ke seluruh penyewa!';

        return back()->with('success', $pesanSukses);
    }

    public function destroyPengumuman($id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        DB::table('pengumumans')->where('id', $id)->delete();

        return back()->with('success', 'Pengumuman / pesan berhasil dihapus.');
    }

    private function masterKostStoragePath(): string
    {
        return storage_path('app/admin_master_kost.json');
    }

    private function defaultMasterKostData(): array
    {
        $kamarDefault = [];
        for ($i = 1; $i <= 13; $i++) {
            $namaKamar = 'Kamar ' . $i;
            $tipe = $i >= 7 ? 'Kamar Atas' : 'Kamar Bawah';
            $kamarDefault[] = [
                'id'          => $i,
                'nomor_kamar' => $namaKamar,
                'tipe_kamar'  => $tipe,
                'harga_sewa'  => 1300000,
                'status'      => 'Tersedia',
                'catatan'     => $tipe,
            ];
        }

        return [
            'fasilitas' => [
                ['id' => 1, 'nama' => 'Kasur & Bantal', 'kategori' => 'Dalam Kamar', 'keterangan' => 'Kasur lengkap dengan bantal', 'aktif' => true],
                ['id' => 2, 'nama' => 'Lemari Pakaian', 'kategori' => 'Dalam Kamar', 'keterangan' => 'Lemari pakaian per kamar', 'aktif' => true],
                ['id' => 3, 'nama' => 'Meja & Kursi Belajar', 'kategori' => 'Dalam Kamar', 'keterangan' => 'Meja dan kursi belajar', 'aktif' => true],
                ['id' => 4, 'nama' => 'Kamar Mandi Dalam', 'kategori' => 'Dalam Kamar', 'keterangan' => 'Kamar mandi pribadi di dalam kamar', 'aktif' => true],
                ['id' => 5, 'nama' => 'Wi-Fi Area Kost', 'kategori' => 'Umum', 'keterangan' => 'Akses internet penghuni kost', 'aktif' => true],
                ['id' => 6, 'nama' => 'Area Parkir Motor', 'kategori' => 'Umum', 'keterangan' => 'Parkir kendaraan roda dua', 'aktif' => true],
                ['id' => 7, 'nama' => 'Dapur / Ruang Bersama', 'kategori' => 'Umum', 'keterangan' => 'Area bersama penghuni kost', 'aktif' => true],
            ],
            'kategori_kerusakan' => [
                ['id' => 1, 'nama' => 'Listrik & Lampu', 'prioritas_default' => 'Tinggi', 'keterangan' => 'Mati lampu, saklar, stopkontak, atau MCB'],
                ['id' => 2, 'nama' => 'Air & Sanitasi', 'prioritas_default' => 'Tinggi', 'keterangan' => 'Kran bocor, air mati/kecil, saluran air, WC/shower'],
                ['id' => 3, 'nama' => 'Furniture & Kamar', 'prioritas_default' => 'Sedang', 'keterangan' => 'Pintu/kunci, lemari, ranjang, meja, jendela'],
                ['id' => 4, 'nama' => 'AC / Kipas / Elektronik', 'prioritas_default' => 'Sedang', 'keterangan' => 'Pendingin ruangan atau perangkat elektronik'],
                ['id' => 5, 'nama' => 'Kebersihan & Lingkungan', 'prioritas_default' => 'Rendah', 'keterangan' => 'Kebersihan area bersama atau lingkungan kost'],
            ],
            'kamar' => $kamarDefault,
        ];
    }

    private function loadMasterKostData(): array
    {
        $default = $this->defaultMasterKostData();
        $path = $this->masterKostStoragePath();

        if (file_exists($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                return [
                    'fasilitas'          => is_array($decoded['fasilitas'] ?? null) ? $decoded['fasilitas'] : $default['fasilitas'],
                    'kategori_kerusakan' => is_array($decoded['kategori_kerusakan'] ?? null) ? $decoded['kategori_kerusakan'] : $default['kategori_kerusakan'],
                    'kamar'              => is_array($decoded['kamar'] ?? null) ? $decoded['kamar'] : $default['kamar'],
                ];
            }
        }

        $this->saveMasterKostData($default);
        return $default;
    }

    private function saveMasterKostData(array $data): void
    {
        $dir = dirname($this->masterKostStoragePath());
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($this->masterKostStoragePath(), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function getKamarFromDbOrDefault(array $defaultKamar): array
    {
        if (!Schema::hasTable('kamars')) {
            return $defaultKamar;
        }

        $rows = DB::table('kamars')->get();
        if ($rows->isEmpty()) {
            return $defaultKamar;
        }

        $byKey = [];
        foreach ($defaultKamar as $item) {
            $byKey[strtolower(trim($item['nomor_kamar']))] = $item;
        }

        foreach ($rows as $idx => $r) {
            $arr = (array) $r;
            $nomor = trim((string) ($arr['nomor_kamar'] ?? $arr['nama_kamar'] ?? $arr['kamar'] ?? ('Kamar ' . ($idx + 1))));
            $key = strtolower($nomor);
            $base = $byKey[$key] ?? [
                'id'          => $arr['id'] ?? ($idx + 1),
                'nomor_kamar' => $nomor,
                'tipe_kamar'  => 'Kamar Kost',
                'harga_sewa'  => 1300000,
                'status'      => 'Tersedia',
                'catatan'     => '',
            ];

            $tipe = $arr['tipe_kamar'] ?? $arr['tipe'] ?? $arr['zona'] ?? $base['tipe_kamar'];
            $hargaRaw = $arr['harga_sewa'] ?? $arr['harga'] ?? $arr['tarif'] ?? $base['harga_sewa'];
            $harga = is_numeric($hargaRaw) ? (int) $hargaRaw : (int) preg_replace('/\D/', '', (string) $hargaRaw);
            if ($harga <= 0) {
                $harga = $base['harga_sewa'];
            }

            $status = $arr['status'] ?? $arr['status_kamar'] ?? $arr['ketersediaan'] ?? $base['status'];
            $catatan = $arr['catatan'] ?? $arr['keterangan'] ?? $arr['deskripsi'] ?? $base['catatan'];

            $byKey[$key] = [
                'id'          => $arr['id'] ?? $base['id'],
                'nomor_kamar' => $nomor,
                'tipe_kamar'  => (string) $tipe,
                'harga_sewa'  => $harga,
                'status'      => (string) $status,
                'catatan'     => (string) $catatan,
            ];
        }

        return array_values($byKey);
    }

    private function getKamarTerpakaiMap(): array
    {
        $terpakai = [];

        if (Schema::hasTable('users')) {
            $userCols = Schema::getColumnListing('users');
            if (in_array('nomor_kamar', $userCols, true)) {
                $q = DB::table('users')->whereNotNull('nomor_kamar');
                if (in_array('role', $userCols, true)) {
                    $q->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa']);
                }
                foreach ($q->pluck('nomor_kamar') as $km) {
                    $key = strtolower(trim((string) $km));
                    if ($key !== '') {
                        $terpakai[$key] = 'Terisi Penyewa';
                    }
                }
            }
        }

        if (Schema::hasTable('bookings')) {
            $bookingCols = Schema::getColumnListing('bookings');
            $kolomKamar = in_array('nomor_kamar', $bookingCols, true)
                ? 'nomor_kamar'
                : (in_array('kamar', $bookingCols, true) ? 'kamar' : null);

            if ($kolomKamar) {
                $q = DB::table('bookings');
                if (in_array('status', $bookingCols, true)) {
                    $q->whereNotIn(DB::raw('LOWER(TRIM(COALESCE(status, "")))'), [
                        'ditolak', 'rejected', 'batal', 'cancelled', 'selesai', 'expired'
                    ]);
                }
                foreach ($q->pluck($kolomKamar) as $km) {
                    $key = strtolower(trim((string) $km));
                    if ($key !== '') {
                        $terpakai[$key] = $terpakai[$key] ?? 'Sedang Dibooking';
                    }
                }
            }
        }

        return $terpakai;
    }

    public function adminKelolaKost()
    {
        $data = $this->loadMasterKostData();
        $kamarSumber = $this->getKamarFromDbOrDefault($data['kamar']);
        $terpakaiMap = $this->getKamarTerpakaiMap();

        $kamars = array_map(function ($room) use ($terpakaiMap) {
            $key = strtolower(trim((string) ($room['nomor_kamar'] ?? '')));
            $statusKamar = $room['status'] ?? 'Tersedia';
            $statusEfektif = $statusKamar;
            $keteranganStatus = 'Kosong & Siap Disewa';

            if (isset($terpakaiMap[$key])) {
                $statusEfektif = 'Terisi';
                $keteranganStatus = $terpakaiMap[$key];
            } elseif (strtolower($statusKamar) === 'perbaikan') {
                $keteranganStatus = 'Dalam Perbaikan';
            } elseif (strtolower($statusKamar) === 'nonaktif') {
                $keteranganStatus = 'Tidak Tersedia / Ditutup';
            }

            $room['status_efektif'] = $statusEfektif;
            $room['keterangan_status'] = $keteranganStatus;
            return $room;
        }, $kamarSumber);

        return view('admin.kelola-kost', [
            'fasilitasList'         => $data['fasilitas'],
            'kategoriKerusakanList' => $data['kategori_kerusakan'],
            'kamarList'             => $kamars,
        ]);
    }

    public function storeFasilitasKost(Request $request)
    {
        $request->validate([
            'nama'       => 'required|string|max:120',
            'kategori'   => 'required|string|max:80',
            'keterangan' => 'nullable|string|max:255',
            'aktif'      => 'nullable|boolean',
        ]);

        $data = $this->loadMasterKostData();
        $nextId = empty($data['fasilitas']) ? 1 : (max(array_column($data['fasilitas'], 'id')) + 1);

        $data['fasilitas'][] = [
            'id'         => $nextId,
            'nama'       => trim($request->nama),
            'kategori'   => trim($request->kategori),
            'keterangan' => trim((string) $request->keterangan),
            'aktif'      => $request->boolean('aktif', true),
        ];

        $this->saveMasterKostData($data);
        return back()->with('success', 'Fasilitas kost berhasil ditambahkan.');
    }

    public function updateFasilitasKost(Request $request, $id)
    {
        $request->validate([
            'nama'       => 'required|string|max:120',
            'kategori'   => 'required|string|max:80',
            'keterangan' => 'nullable|string|max:255',
            'aktif'      => 'nullable|boolean',
        ]);

        $data = $this->loadMasterKostData();
        foreach ($data['fasilitas'] as &$item) {
            if ((int) $item['id'] === (int) $id) {
                $item['nama'] = trim($request->nama);
                $item['kategori'] = trim($request->kategori);
                $item['keterangan'] = trim((string) $request->keterangan);
                $item['aktif'] = $request->boolean('aktif', false);
                break;
            }
        }
        unset($item);

        $this->saveMasterKostData($data);
        return back()->with('success', 'Data fasilitas kost berhasil diperbarui.');
    }

    public function destroyFasilitasKost($id)
    {
        $data = $this->loadMasterKostData();
        $data['fasilitas'] = array_values(array_filter(
            $data['fasilitas'],
            fn($item) => (int) $item['id'] !== (int) $id
        ));

        $this->saveMasterKostData($data);
        return back()->with('success', 'Fasilitas kost berhasil dihapus.');
    }

    public function storeKategoriKerusakan(Request $request)
    {
        $request->validate([
            'nama'              => 'required|string|max:120',
            'prioritas_default' => 'required|in:Rendah,Sedang,Tinggi',
            'keterangan'        => 'nullable|string|max:255',
        ]);

        $data = $this->loadMasterKostData();
        $nextId = empty($data['kategori_kerusakan']) ? 1 : (max(array_column($data['kategori_kerusakan'], 'id')) + 1);

        $data['kategori_kerusakan'][] = [
            'id'                => $nextId,
            'nama'              => trim($request->nama),
            'prioritas_default' => $request->prioritas_default,
            'keterangan'        => trim((string) $request->keterangan),
        ];

        $this->saveMasterKostData($data);
        return back()->with('success', 'Kategori kerusakan berhasil ditambahkan.');
    }

    public function updateKategoriKerusakan(Request $request, $id)
    {
        $request->validate([
            'nama'              => 'required|string|max:120',
            'prioritas_default' => 'required|in:Rendah,Sedang,Tinggi',
            'keterangan'        => 'nullable|string|max:255',
        ]);

        $data = $this->loadMasterKostData();
        foreach ($data['kategori_kerusakan'] as &$item) {
            if ((int) $item['id'] === (int) $id) {
                $item['nama'] = trim($request->nama);
                $item['prioritas_default'] = $request->prioritas_default;
                $item['keterangan'] = trim((string) $request->keterangan);
                break;
            }
        }
        unset($item);

        $this->saveMasterKostData($data);
        return back()->with('success', 'Kategori kerusakan berhasil diperbarui.');
    }

    public function destroyKategoriKerusakan($id)
    {
        $data = $this->loadMasterKostData();
        $data['kategori_kerusakan'] = array_values(array_filter(
            $data['kategori_kerusakan'],
            fn($item) => (int) $item['id'] !== (int) $id
        ));

        $this->saveMasterKostData($data);
        return back()->with('success', 'Kategori kerusakan berhasil dihapus.');
    }

    public function updateKamarKost(Request $request, $nomorKamar)
    {
        $request->validate([
            'tipe_kamar' => 'required|string|max:80',
            'harga_sewa' => 'required|integer|min:0',
            'status'     => 'required|in:Tersedia,Perbaikan,Nonaktif',
            'catatan'    => 'nullable|string|max:255',
        ]);

        $targetKey = strtolower(trim(urldecode((string) $nomorKamar)));
        $data = $this->loadMasterKostData();

        foreach ($data['kamar'] as &$room) {
            if (strtolower(trim((string) $room['nomor_kamar'])) === $targetKey) {
                $room['tipe_kamar'] = trim($request->tipe_kamar);
                $room['harga_sewa'] = (int) $request->harga_sewa;
                $room['status'] = $request->status;
                $room['catatan'] = trim((string) $request->catatan);
                break;
            }
        }
        unset($room);

        $this->saveMasterKostData($data);

        if (Schema::hasTable('kamars')) {
            $cols = Schema::getColumnListing('kamars');
            $kolomNomor = in_array('nomor_kamar', $cols, true)
                ? 'nomor_kamar'
                : (in_array('nama_kamar', $cols, true) ? 'nama_kamar' : (in_array('kamar', $cols, true) ? 'kamar' : null));

            if ($kolomNomor) {
                $updateDb = [];
                if (in_array('tipe_kamar', $cols, true))   $updateDb['tipe_kamar'] = trim($request->tipe_kamar);
                if (in_array('tipe', $cols, true))         $updateDb['tipe'] = trim($request->tipe_kamar);
                if (in_array('harga_sewa', $cols, true))   $updateDb['harga_sewa'] = (int) $request->harga_sewa;
                if (in_array('harga', $cols, true))        $updateDb['harga'] = (int) $request->harga_sewa;
                if (in_array('status', $cols, true))       $updateDb['status'] = $request->status;
                if (in_array('status_kamar', $cols, true)) $updateDb['status_kamar'] = $request->status;
                if (in_array('catatan', $cols, true))      $updateDb['catatan'] = trim((string) $request->catatan);
                if (in_array('keterangan', $cols, true))   $updateDb['keterangan'] = trim((string) $request->catatan);
                if (in_array('updated_at', $cols, true))   $updateDb['updated_at'] = \Carbon\Carbon::now();

                if (!empty($updateDb)) {
                    DB::table('kamars')
                        ->whereRaw('LOWER(TRIM(COALESCE(' . $kolomNomor . ', ""))) = ?', [$targetKey])
                        ->update($updateDb);
                }
            }
        }

        return back()->with('success', 'Informasi & status ' . urldecode((string) $nomorKamar) . ' berhasil diperbarui.');
    }
private function resolveFasilitasIcon(array $fasilitas): string
    {
        if (!empty($fasilitas['ikon'])) {
            return trim((string) $fasilitas['ikon']);
        }

        $nama = strtolower(trim((string) ($fasilitas['nama'] ?? '')));
        $kategori = strtolower(trim((string) ($fasilitas['kategori'] ?? '')));
        $teks = str_replace('-', '', $nama . ' ' . $kategori);

        $matched = match (true) {
            str_contains($teks, 'wifi') || str_contains($teks, 'internet') => 'wifi',
            str_contains($teks, 'parkir') || str_contains($teks, 'motor') || str_contains($teks, 'mobil') => 'car',
            str_contains($teks, 'mandi') || str_contains($teks, 'shower') || str_contains($teks, 'wc') || str_contains($teks, 'air') => 'bath',
            str_contains($teks, 'dapur') || str_contains($teks, 'kulkas') || str_contains($teks, 'kompor') => 'utensils',
            str_contains($teks, 'ac') || str_contains($teks, 'kipas') || str_contains($teks, 'pendingin') => 'air-vent',
            str_contains($teks, 'listrik') || str_contains($teks, 'lampu') || str_contains($teks, 'token') => 'zap',
            str_contains($teks, 'lemari') || str_contains($teks, 'door') => 'door-closed',
            str_contains($teks, 'meja') || str_contains($teks, 'kursi') || str_contains($teks, 'belajar') => 'table',
            str_contains($teks, 'cermin') => 'flip-horizontal-2',
            str_contains($teks, 'kasur') || str_contains($teks, 'springbed') || str_contains($teks, 'bantal') => 'bed-single',
            str_contains($teks, 'cctv') || str_contains($teks, 'keamanan') || str_contains($teks, 'satpam') => 'shield-check',
            default => null,
        };

        if ($matched !== null) {
            return $matched;
        }

        // Fallback berbasis kategori sebelum jatuh ke ikon generik
        if (str_contains($kategori, 'dalam kamar')) {
            return 'door-open';
        }

        if (str_contains($kategori, 'umum')) {
            return 'building-2';
        }

        return 'check-circle-2';
    }
    
}