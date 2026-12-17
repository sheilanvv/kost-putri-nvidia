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
    private function tableName(string $singular, string $plural): string
    {
        if (Schema::hasTable($singular)) {
            return $singular;
        }
        if (Schema::hasTable($plural)) {
            return $plural;
        }
        return $singular;
    }

    private function pkName(string $table, array $candidates): string
    {
        $cols = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        foreach ($candidates as $col) {
            if (in_array($col, $cols, true)) {
                return $col;
            }
        }
        return $candidates[0] ?? 'id';
    }

    private function colName(string $table, array $candidates): ?string
    {
        $cols = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        foreach ($candidates as $col) {
            if (in_array($col, $cols, true)) {
                return $col;
            }
        }
        return null;
    }

    private function resolveStatusValue(string $table, string $column, array $preferredCandidates): string
    {
        $fallback = $preferredCandidates[0] ?? 'Ditolak';

        try {
            $colInfo = DB::selectOne(
                "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1",
                [$table, $column]
            );

            $columnType = (string) ($colInfo->COLUMN_TYPE ?? '');
            if (preg_match('/^enum\((.*)\)$/i', $columnType, $matches)) {
                preg_match_all("/'((?:\\\\'|[^'])*)'/", $matches[1], $valMatches);
                $allowed = array_map(fn($v) => str_replace("\\'", "'", $v), $valMatches[1] ?? []);

                if (!empty($allowed)) {
                    foreach ($preferredCandidates as $candidate) {
                        foreach ($allowed as $opt) {
                            if (strcasecmp($opt, $candidate) === 0) {
                                return $opt;
                            }
                        }
                    }

                    foreach ($preferredCandidates as $candidate) {
                        $needle = strtolower(trim($candidate));
                        foreach ($allowed as $opt) {
                            if (str_contains(strtolower($opt), $needle)) {
                                return $opt;
                            }
                        }
                    }

                    return $allowed[0];
                }
            }
        } catch (\Throwable $e) {
            // Gunakan fallback jika metadata kolom tidak dapat dibaca
        }

        return $fallback;
    }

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

        $emailCek = session('penyewa_email') ?? session('last_booking_email');

        if ($emailCek) {
            $bookingTable = $this->tableName('booking', 'bookings');
            $userTable = $this->tableName('pengguna', 'users');

            $bookingCols = Schema::getColumnListing($bookingTable);
            $bookingPk = $this->pkName($bookingTable, ['id_booking', 'id']);
            $bookingStatusCol = $this->colName($bookingTable, ['status_booking', 'status']);

            if (in_array('email', $bookingCols, true)) {
                $bookingUser = DB::table($bookingTable)
                    ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($emailCek))])
                    ->orderByDesc($bookingPk)
                    ->first();
            } elseif (in_array('id_pengguna', $bookingCols, true) || in_array('user_id', $bookingCols, true)) {
                $userPk = $this->pkName($userTable, ['id_pengguna', 'id']);
                $u = DB::table($userTable)->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($emailCek))])->first();
                if ($u) {
                    $fk = in_array('id_pengguna', $bookingCols, true) ? 'id_pengguna' : 'user_id';
                    $bookingUser = DB::table($bookingTable)->where($fk, $u->{$userPk})->orderByDesc($bookingPk)->first();
                }
            }

            $statusBookingVal = $bookingUser ? ($bookingUser->{$bookingStatusCol ?? 'status_booking'} ?? $bookingUser->status ?? '') : '';
            if ($bookingUser && in_array(strtolower(trim((string) $statusBookingVal)), ['berhasil', 'diterima', 'disetujui'], true)) {
                $userPenyewa = DB::table($userTable)
                    ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($emailCek))])
                    ->whereIn(DB::raw('LOWER(TRIM(COALESCE(role, "")))'), ['penyewa', 'calon penyewa'])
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
        $bookingTable = $this->tableName('booking', 'bookings');
        $userTable = $this->tableName('pengguna', 'users');
        $kamarTable = $this->tableName('kamar', 'kamars');

        $userCols = Schema::getColumnListing($userTable);
        $bookingCols = Schema::getColumnListing($bookingTable);

        $terisiUser = false;
        if (in_array('nomor_kamar', $userCols, true)) {
            $qUser = DB::table($userTable)->whereRaw('LOWER(TRIM(COALESCE(nomor_kamar, ""))) = ?', [strtolower($nomorKamar)]);
            if (in_array('role', $userCols, true)) {
                $qUser->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa']);
            }
            $terisiUser = $qUser->exists();
        }

        $terisiBooking = false;
        if (in_array('nomor_kamar', $bookingCols, true)) {
            $stCol = $this->colName($bookingTable, ['status_booking', 'status']);
            $qBook = DB::table($bookingTable)->whereRaw('LOWER(TRIM(COALESCE(nomor_kamar, ""))) = ?', [strtolower($nomorKamar)]);
            if ($stCol) {
                $qBook->whereIn(DB::raw('LOWER(TRIM(COALESCE(' . $stCol . ', "")))'), ['berhasil', 'diterima', 'disetujui', 'menunggu', 'pending']);
            }
            $terisiBooking = $qBook->exists();
        }

        if ($terisiUser || $terisiBooking) {
            return back()->withInput()->withErrors([
                'nomor_kamar' => $nomorKamar . ' sudah terisi! Silakan pilih nomor kamar lain yang masih tersedia.',
            ]);
        }

        $email = strtolower(trim($request->email));
        $nama = trim($request->nama);
        $noHp = trim($request->no_hp);

        $userPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $userExisting = DB::table($userTable)->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();

        $kamarIdResolved = $request->kamar_id ?? null;
        if (!$kamarIdResolved && Schema::hasTable($kamarTable)) {
            $kamarPk = $this->pkName($kamarTable, ['id_kamar', 'id']);
            $kamarNumCol = $this->colName($kamarTable, ['nomor_kamar', 'nama_kamar', 'kamar']);
            if ($kamarNumCol) {
                $kamarRow = DB::table($kamarTable)->whereRaw('LOWER(TRIM(COALESCE(' . $kamarNumCol . ', ""))) = ?', [strtolower($nomorKamar)])->first();
                if ($kamarRow) {
                    $kamarIdResolved = $kamarRow->{$kamarPk};
                }
            }
        }

        $bookingData = [];
        if (in_array('id_pengguna', $bookingCols, true))    $bookingData['id_pengguna'] = $userExisting->{$userPk} ?? null;
        if (in_array('user_id', $bookingCols, true))        $bookingData['user_id'] = $userExisting->{$userPk} ?? null;
        if (in_array('nama', $bookingCols, true))           $bookingData['nama'] = $nama;
        if (in_array('nama_lengkap', $bookingCols, true))   $bookingData['nama_lengkap'] = $nama;
        if (in_array('name', $bookingCols, true))           $bookingData['name'] = $nama;
        if (in_array('email', $bookingCols, true))          $bookingData['email'] = $email;
        if (in_array('no_hp', $bookingCols, true))          $bookingData['no_hp'] = $noHp;
        if (in_array('no_telepon', $bookingCols, true))     $bookingData['no_telepon'] = $noHp;
        if (in_array('no_tlp', $bookingCols, true))         $bookingData['no_tlp'] = $noHp;
        if (in_array('nomor_telepon', $bookingCols, true))  $bookingData['nomor_telepon'] = $noHp;

        $kategoriFull = $nomorKamar . ' - ' . trim($request->kategori_kamar);
        if (in_array('kategori_kamar', $bookingCols, true)) $bookingData['kategori_kamar'] = $kategoriFull;
        if (in_array('kategori', $bookingCols, true))       $bookingData['kategori'] = $kategoriFull;
        if (in_array('nomor_kamar', $bookingCols, true))    $bookingData['nomor_kamar'] = $nomorKamar;

        if (in_array('id_kamar', $bookingCols, true) && $kamarIdResolved) {
            $bookingData['id_kamar'] = $kamarIdResolved;
        }
        if (in_array('kamar_id', $bookingCols, true) && $kamarIdResolved) {
            $bookingData['kamar_id'] = $kamarIdResolved;
        }
        if (in_array('tanggal_booking', $bookingCols, true))    $bookingData['tanggal_booking'] = now()->format('Y-m-d');
        if (in_array('tanggal_mulai_sewa', $bookingCols, true)) $bookingData['tanggal_mulai_sewa'] = $request->tanggal_masuk ?? now()->format('Y-m-d');
        if (in_array('tanggal_masuk', $bookingCols, true))      $bookingData['tanggal_masuk'] = $request->tanggal_masuk ?? now()->format('Y-m-d');
        if (in_array('durasi_bulan', $bookingCols, true))       $bookingData['durasi_bulan'] = $request->durasi_bulan ?? 1;

        if (in_array('status_booking', $bookingCols, true))     $bookingData['status_booking'] = 'Menunggu';
        if (in_array('status', $bookingCols, true))             $bookingData['status'] = 'Menunggu';
        if (in_array('created_at', $bookingCols, true))         $bookingData['created_at'] = now();
        if (in_array('updated_at', $bookingCols, true))         $bookingData['updated_at'] = now();

        DB::table($bookingTable)->insert($bookingData);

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

    private function matchesSelectedRole(?string $userRole, string $selectedRole): bool
    {
        $normalizedUserRole = strtolower(trim((string) $userRole));
        $normalizedSelected = strtolower(trim($selectedRole));

        if ($normalizedSelected === 'penyewa') {
            return in_array($normalizedUserRole, ['penyewa', 'calon penyewa'], true);
        }

        return $normalizedUserRole === $normalizedSelected;
    }

    private function attemptRoleLogin(Request $request, string $selectedRole): ?\Illuminate\Http\RedirectResponse
    {
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $userTable = $this->tableName('pengguna', 'users');

        $user = DB::table($userTable)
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
        $id = $admin->id_pengguna ?? $admin->id;
        $nama = $admin->nama_lengkap ?? $admin->name ?? $admin->username ?? 'Admin';

        session([
            'admin_id' => $id,
            'admin_name' => $nama,
            'admin_email' => $admin->email,
        ]);

        return redirect()->route('admin.dashboard');
    }

    private function loginAsPetugas(object $petugas): \Illuminate\Http\RedirectResponse
    {
        $id = $petugas->id_pengguna ?? $petugas->id;
        $nama = $petugas->nama_lengkap ?? $petugas->name ?? $petugas->username ?? 'Petugas';

        session([
            'petugas_id' => $id,
            'petugas_name' => $nama,
            'petugas_email' => $petugas->email,
        ]);

        return redirect()->route('petugas.dashboard');
    }

    private function loginAsPenyewa(object $penyewa): \Illuminate\Http\RedirectResponse
    {
        $id = $penyewa->id_pengguna ?? $penyewa->id;
        $nama = $penyewa->nama_lengkap ?? $penyewa->name ?? $penyewa->username ?? 'Penyewa';

        session([
            'penyewa_id' => $id,
            'penyewa_name' => $nama,
            'penyewa_email' => $penyewa->email,
            'penyewa_role' => $penyewa->role,
        ]);

        return redirect()->route('penyewa.dashboard');
    }

    private function cariKamarKosong(): string
    {
        $userTable = $this->tableName('pengguna', 'users');
        $userCols = Schema::getColumnListing($userTable);
        $kamarTerpakai = [];

        if (in_array('nomor_kamar', $userCols, true)) {
            $q = DB::table($userTable)->whereNotNull('nomor_kamar');
            if (in_array('role', $userCols, true)) {
                $q->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa']);
            }
            $kamarTerpakai = $q->pluck('nomor_kamar')->toArray();
        }

        for ($i = 1; $i <= 15; $i++) {
            $kandidat = 'Kamar ' . $i;
            if (!in_array($kandidat, $kamarTerpakai, true)) {
                return $kandidat;
            }
        }

        return 'Kamar ' . rand(1, 15);
    }

    // ==========================================
    // LOGIN & LOGOUT KHUSUS ADMIN & PETUGAS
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

        $userTable = $this->tableName('pengguna', 'users');
        $userCols = Schema::getColumnListing($userTable);
        $pk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $nameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
        $hpCol = $this->colName($userTable, ['no_telepon', 'no_hp', 'no_tlp']);

        $query = DB::table($userTable)->orderByDesc($pk);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $nameCol, $userCols) {
                if ($nameCol) {
                    $q->where($nameCol, 'like', "%{$search}%");
                }
                if (in_array('email', $userCols, true)) {
                    $q->orWhere('email', 'like', "%{$search}%");
                }
                if (in_array('nomor_kamar', $userCols, true)) {
                    $q->orWhere('nomor_kamar', 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('role') && $request->role !== 'Semua Role' && in_array('role', $userCols, true)) {
            $query->where('role', $request->role);
        }

        $penggunas = $query->get()->map(function ($row) use ($pk, $nameCol, $hpCol) {
            $row->id = $row->id ?? $row->{$pk};
            $row->name = $row->name ?? ($nameCol ? ($row->{$nameCol} ?? '-') : '-');
            $row->no_hp = $row->no_hp ?? ($hpCol ? ($row->{$hpCol} ?? '-') : '-');
            return $row;
        });

        return view('admin.pengguna', compact('penggunas'));
    }

    public function storePenggunaAdmin(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $userTable = $this->tableName('pengguna', 'users');

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => "required|email|max:255|unique:{$userTable},email",
            'no_hp'    => 'required|string|max:50',
            'role'     => 'required|in:Admin,Petugas',
            'password' => 'nullable|string|min:6',
        ]);

        $userCols      = Schema::getColumnListing($userTable);
        $waktuSekarang = \Carbon\Carbon::now();
        $nama          = trim($request->name);
        $email         = strtolower(trim($request->email));
        $noHp          = trim($request->no_hp);
        $role          = $request->role;

        $defaultPasswordByRole = $role === 'Admin' ? 'admin123' : 'petugas123';
        $passwordPlain         = $request->filled('password') ? $request->password : $defaultPasswordByRole;

        $insertUser = [];

        if (in_array('kode_penyewa', $userCols, true) && $role === 'Penyewa') {
            $insertUser['kode_penyewa'] = 'PNY-' . strtoupper(Str::random(6));
        }

        if (in_array('username', $userCols, true)) {
            $sumberUsername = strstr($email, '@', true) ?: $nama;
            $baseUsername   = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) $sumberUsername));
            $baseUsername   = trim((string) preg_replace('/_+/', '_', $baseUsername), '_');
            if ($baseUsername === '') {
                $baseUsername = 'user';
            }

            $kandidatUsername = $baseUsername;
            $counter = 1;
            while (DB::table($userTable)->where('username', $kandidatUsername)->exists()) {
                $kandidatUsername = $baseUsername . '_' . $counter;
                $counter++;
            }
            $insertUser['username'] = $kandidatUsername;
        }

        if (in_array('nama_lengkap', $userCols, true)) $insertUser['nama_lengkap'] = $nama;
        if (in_array('name', $userCols, true))         $insertUser['name'] = $nama;
        if (in_array('nama', $userCols, true))         $insertUser['nama'] = $nama;
        if (in_array('email', $userCols, true))        $insertUser['email'] = $email;
        if (in_array('password', $userCols, true))     $insertUser['password'] = Hash::make($passwordPlain);
        if (in_array('role', $userCols, true))         $insertUser['role'] = $role;
        if (in_array('nomor_kamar', $userCols, true))  $insertUser['nomor_kamar'] = null;
        if (in_array('no_telepon', $userCols, true))   $insertUser['no_telepon'] = $noHp;
        if (in_array('no_hp', $userCols, true))        $insertUser['no_hp'] = $noHp;
        if (in_array('no_tlp', $userCols, true))       $insertUser['no_tlp'] = $noHp;
        if (in_array('created_at', $userCols, true))   $insertUser['created_at'] = $waktuSekarang;
        if (in_array('updated_at', $userCols, true))   $insertUser['updated_at'] = $waktuSekarang;

        DB::table($userTable)->insert($insertUser);

        return back()->with('success', 'Akun ' . $role . ' atas nama ' . $nama . ' berhasil ditambahkan (password awal: ' . $passwordPlain . ').');
    }

    public function updatePenggunaAdmin(Request $request, $id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $userTable = $this->tableName('pengguna', 'users');
        $userCols  = Schema::getColumnListing($userTable);
        $pk        = $this->pkName($userTable, ['id_pengguna', 'id']);

        $targetUser = DB::table($userTable)->where($pk, $id)->first();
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

        $nama       = trim($request->name);
        $noHp       = trim($request->no_hp);
        $role       = $request->role;
        $nomorKamar = $role === 'Penyewa' ? trim((string) $request->nomor_kamar) : null;

        if ($role === 'Penyewa' && !empty($nomorKamar) && in_array('nomor_kamar', $userCols, true)) {
            $kamarDipakai = DB::table($userTable)
                ->where($pk, '!=', $id)
                ->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa'])
                ->whereRaw('LOWER(TRIM(COALESCE(nomor_kamar, ""))) = ?', [strtolower($nomorKamar)])
                ->exists();

            if ($kamarDipakai) {
                return back()->with('error', $nomorKamar . ' sudah ditempati penyewa lain.');
            }
        }

        $updateData = [];
        if (in_array('nama_lengkap', $userCols, true)) $updateData['nama_lengkap'] = $nama;
        if (in_array('name', $userCols, true))         $updateData['name'] = $nama;
        if (in_array('nama', $userCols, true))         $updateData['nama'] = $nama;
        if (in_array('no_telepon', $userCols, true))   $updateData['no_telepon'] = $noHp;
        if (in_array('no_hp', $userCols, true))        $updateData['no_hp'] = $noHp;
        if (in_array('no_tlp', $userCols, true))       $updateData['no_tlp'] = $noHp;
        if (in_array('role', $userCols, true))         $updateData['role'] = $role;
        if (in_array('nomor_kamar', $userCols, true))  $updateData['nomor_kamar'] = $nomorKamar !== '' ? $nomorKamar : null;

        if ($request->filled('password') && in_array('password', $userCols, true)) {
            $updateData['password'] = Hash::make($request->password);
        }

        if (in_array('updated_at', $userCols, true)) {
            $updateData['updated_at'] = \Carbon\Carbon::now();
        }

        DB::table($userTable)->where($pk, $id)->update($updateData);

        return back()->with('success', 'Data pengguna ' . $nama . ' berhasil diperbarui.');
    }

    public function adminPengaduan(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $userTable = $this->tableName('pengguna', 'users');

        $pCols = Schema::getColumnListing($pengaduanTable);
        $uCols = Schema::getColumnListing($userTable);

        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $fkUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : (in_array('user_id', $pCols, true) ? 'user_id' : 'id_pengguna');
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);

        $query = DB::table($pengaduanTable)
            ->leftJoin($userTable, "{$pengaduanTable}.{$fkUser}", '=', "{$userTable}.{$uPk}")
            ->select(
                "{$pengaduanTable}.*",
                DB::raw($uNameCol ? "COALESCE({$userTable}.{$uNameCol}, 'Penyewa') as pelapor" : "'Penyewa' as pelapor"),
                DB::raw(in_array('nomor_kamar', $uCols, true) ? "{$userTable}.nomor_kamar" : "NULL as nomor_kamar")
            )
            ->orderByDesc("{$pengaduanTable}.{$pPk}");

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $userTable, $uNameCol, $pengaduanTable, $pCols) {
                if ($uNameCol) {
                    $q->where("{$userTable}.{$uNameCol}", 'like', "%{$search}%");
                }
                if (in_array('deskripsi', $pCols, true)) {
                    $q->orWhere("{$pengaduanTable}.deskripsi", 'like', "%{$search}%");
                }
                if (in_array('lokasi', $pCols, true)) {
                    $q->orWhere("{$pengaduanTable}.lokasi", 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status' && in_array('status', $pCols, true)) {
            $query->where("{$pengaduanTable}.status", $request->status);
        }

        $pengaduans = $query->get();

        return view('admin.pengaduan', compact('pengaduans'));
    }

    public function adminTransaksi(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $userTable = $this->tableName('pengguna', 'users');

        $tCols = Schema::getColumnListing($tagihanTable);
        $uCols = Schema::getColumnListing($userTable);
        $tPk = $this->pkName($tagihanTable, ['id_tagihan', 'id']);
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $fkUser = in_array('id_pengguna', $tCols, true) ? 'id_pengguna' : 'user_id';
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);

        $bulanCol = $this->colName($tagihanTable, ['bulan_tagihan', 'bulan']);
        $jumlahCol = $this->colName($tagihanTable, ['jumlah', 'nominal', 'total']);
        $metodeCol = $this->colName($tagihanTable, ['metode_pembayaran', 'metode']);
        $statusCol = $this->colName($tagihanTable, ['status_pembayaran', 'status']);

        $query = DB::table($tagihanTable)
            ->leftJoin($userTable, "{$tagihanTable}.{$fkUser}", '=', "{$userTable}.{$uPk}")
            ->select(
                "{$tagihanTable}.{$tPk} as id",
                DB::raw($uNameCol ? "COALESCE({$userTable}.{$uNameCol}, 'Penyewa') as nama_penyewa" : "'Penyewa' as nama_penyewa"),
                DB::raw(
                    in_array('nomor_kamar', $uCols, true) && in_array('nomor_kamar', $tCols, true)
                        ? "COALESCE({$userTable}.nomor_kamar, {$tagihanTable}.nomor_kamar, '-') as nomor_kamar"
                        : (in_array('nomor_kamar', $tCols, true) ? "COALESCE({$tagihanTable}.nomor_kamar, '-') as nomor_kamar" : "'-' as nomor_kamar")
                ),
                DB::raw($bulanCol ? "{$tagihanTable}.{$bulanCol} as bulan_tagihan" : "'-' as bulan_tagihan"),
                DB::raw($jumlahCol ? "{$tagihanTable}.{$jumlahCol} as jumlah" : "0 as jumlah"),
                DB::raw($metodeCol ? "{$tagihanTable}.{$metodeCol} as metode_pembayaran" : "'Midtrans' as metode_pembayaran"),
                DB::raw($statusCol ? "{$tagihanTable}.{$statusCol} as status_pembayaran" : "'Belum Lunas' as status_pembayaran")
            )
            ->orderByDesc("{$tagihanTable}.{$tPk}");

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $userTable, $uNameCol, $tagihanTable, $bulanCol) {
                if ($uNameCol) {
                    $q->where("{$userTable}.{$uNameCol}", 'like', "%{$search}%");
                }
                if ($bulanCol) {
                    $q->orWhere("{$tagihanTable}.{$bulanCol}", 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status' && $statusCol) {
            $query->where("{$tagihanTable}.{$statusCol}", $request->status);
        }

        $transaksis = $query->get();

        return view('admin.transaksi', compact('transaksis'));
    }

    public function adminBooking(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $bookingTable = $this->tableName('booking', 'bookings');
        $userTable = $this->tableName('pengguna', 'users');
        $kamarTable = $this->tableName('kamar', 'kamars');

        $bCols = Schema::getColumnListing($bookingTable);
        $bPk = $this->pkName($bookingTable, ['id_booking', 'id']);
        $statusCol = $this->colName($bookingTable, ['status_booking', 'status']);

        $uCols = Schema::hasTable($userTable) ? Schema::getColumnListing($userTable) : [];
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
        $uHpCol = $this->colName($userTable, ['no_telepon', 'no_hp', 'no_tlp']);
        $fkUser = in_array('id_pengguna', $bCols, true) ? 'id_pengguna' : (in_array('user_id', $bCols, true) ? 'user_id' : null);

        $kPk = $this->pkName($kamarTable, ['id_kamar', 'id']);
        $kNumCol = $this->colName($kamarTable, ['nomor_kamar', 'nama_kamar', 'kamar']);
        $fkKamar = in_array('id_kamar', $bCols, true) ? 'id_kamar' : (in_array('kamar_id', $bCols, true) ? 'kamar_id' : null);

        $hasUserJoin = $fkUser && Schema::hasTable($userTable);
        $hasKamarJoin = $fkKamar && Schema::hasTable($kamarTable);

        $query = DB::table($bookingTable);

        if ($hasUserJoin) {
            $query->leftJoin($userTable, "{$bookingTable}.{$fkUser}", '=', "{$userTable}.{$uPk}");
        }
        if ($hasKamarJoin) {
            $query->leftJoin($kamarTable, "{$bookingTable}.{$fkKamar}", '=', "{$kamarTable}.{$kPk}");
        }

        $selects = [
            "{$bookingTable}.*",
            "{$bookingTable}.{$bPk} as id",
        ];

        if ($statusCol && $statusCol !== 'status') {
            $selects[] = "{$bookingTable}.{$statusCol} as status";
        }
        if (!in_array('nama', $bCols, true) && $hasUserJoin && $uNameCol) {
            $selects[] = DB::raw("{$userTable}.{$uNameCol} as nama");
        }
        if (!in_array('email', $bCols, true) && $hasUserJoin && in_array('email', $uCols, true)) {
            $selects[] = DB::raw("{$userTable}.email as email");
        }
        if (!in_array('no_hp', $bCols, true) && $hasUserJoin && $uHpCol) {
            $selects[] = DB::raw("{$userTable}.{$uHpCol} as no_hp");
        }

        if (!in_array('nomor_kamar', $bCols, true)) {
            if ($hasKamarJoin && $kNumCol) {
                $selects[] = DB::raw("{$kamarTable}.{$kNumCol} as nomor_kamar");
            } else {
                $selects[] = DB::raw("NULL as nomor_kamar");
            }
        } elseif ($hasKamarJoin && $kNumCol) {
            $selects[] = DB::raw("COALESCE({$bookingTable}.nomor_kamar, {$kamarTable}.{$kNumCol}) as nomor_kamar");
        }

        $query->select($selects)->orderByDesc("{$bookingTable}.{$bPk}");

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $bookingTable, $bCols, $userTable, $uNameCol, $uCols, $hasUserJoin) {
                $hasCondition = false;
                if (in_array('nama', $bCols, true)) {
                    $q->where("{$bookingTable}.nama", 'like', "%{$search}%");
                    $hasCondition = true;
                }
                if (in_array('email', $bCols, true)) {
                    $method = $hasCondition ? 'orWhere' : 'where';
                    $q->{$method}("{$bookingTable}.email", 'like', "%{$search}%");
                    $hasCondition = true;
                }
                if ($hasUserJoin && $uNameCol) {
                    $method = $hasCondition ? 'orWhere' : 'where';
                    $q->{$method}("{$userTable}.{$uNameCol}", 'like', "%{$search}%");
                    $hasCondition = true;
                }
                if ($hasUserJoin && in_array('email', $uCols, true)) {
                    $method = $hasCondition ? 'orWhere' : 'where';
                    $q->{$method}("{$userTable}.email", 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status' && $statusCol) {
            $statusFilter = strtolower(trim((string) $request->status));
            if (in_array($statusFilter, ['ditolak', 'gagal', 'rejected'], true)) {
                $query->whereIn(DB::raw("LOWER(TRIM(COALESCE({$bookingTable}.{$statusCol}, '')))"), ['ditolak', 'gagal', 'rejected']);
            } elseif (in_array($statusFilter, ['berhasil', 'diterima', 'disetujui'], true)) {
                $query->whereIn(DB::raw("LOWER(TRIM(COALESCE({$bookingTable}.{$statusCol}, '')))"), ['berhasil', 'diterima', 'disetujui']);
            } else {
                $query->whereRaw("LOWER(TRIM(COALESCE({$bookingTable}.{$statusCol}, ''))) = ?", [$statusFilter]);
            }
        }

        $bookings = $query->get();

        return view('admin.booking', compact('bookings'));
    }

    public function approveBooking($id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $bookingTable = $this->tableName('booking', 'bookings');
        $userTable = $this->tableName('pengguna', 'users');
        $tagihanTable = $this->tableName('tagihan', 'tagihans');

        $bookingCols = Schema::getColumnListing($bookingTable);
        $bPk = $this->pkName($bookingTable, ['id_booking', 'id']);

        $booking = DB::table($bookingTable)->where($bPk, $id)->first();
        if (!$booking) {
            return back()->with('error', 'Data booking tidak ditemukan.');
        }

        $nomorKamar = trim((string) ($booking->nomor_kamar ?? ''));
        if ($nomorKamar === '' || $nomorKamar === '-' || !preg_match('/^Kamar\s+\d+$/i', $nomorKamar)) {
            $nomorKamar = $this->cariKamarKosong();
        }

        $waktuSekarang = \Carbon\Carbon::now();

        $updateBooking = [];
        if (in_array('status_booking', $bookingCols, true)) {
            $updateBooking['status_booking'] = $this->resolveStatusValue(
                $bookingTable,
                'status_booking',
                ['Berhasil', 'Disetujui', 'Diterima', 'Approved', 'approved', 'berhasil']
            );
        }
        if (in_array('status', $bookingCols, true)) {
            $updateBooking['status'] = $this->resolveStatusValue(
                $bookingTable,
                'status',
                ['Berhasil', 'Disetujui', 'Diterima', 'Approved', 'approved', 'berhasil']
            );
        }
        if (in_array('nomor_kamar', $bookingCols, true))    $updateBooking['nomor_kamar'] = $nomorKamar;
        if (in_array('updated_at', $bookingCols, true))     $updateBooking['updated_at'] = $waktuSekarang;

        if (!empty($updateBooking)) {
            DB::table($bookingTable)->where($bPk, $id)->update($updateBooking);
        }

        $userCols = Schema::getColumnListing($userTable);
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
        $uHpCol = $this->colName($userTable, ['no_telepon', 'no_hp', 'no_tlp']);

        $emailBooking = strtolower(trim((string) ($booking->email ?? '')));
        $namaBooking = trim((string) ($booking->nama ?? $booking->nama_lengkap ?? $booking->name ?? 'Penyewa'));
        $noHpBooking = trim((string) ($booking->no_hp ?? $booking->no_telepon ?? $booking->no_tlp ?? '-'));

        $user = DB::table($userTable)
            ->where(function ($q) use ($booking, $emailBooking, $namaBooking, $uPk, $uNameCol) {
                $hasCond = false;
                $idRef = $booking->id_pengguna ?? $booking->user_id ?? null;
                if (!empty($idRef)) {
                    $q->where($uPk, $idRef);
                    $hasCond = true;
                }
                if ($emailBooking !== '') {
                    $method = $hasCond ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}('LOWER(TRIM(email)) = ?', [$emailBooking]);
                    $hasCond = true;
                }
                if ($namaBooking !== '' && $namaBooking !== 'Penyewa' && $uNameCol) {
                    $method = $hasCond ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}("LOWER(TRIM({$uNameCol})) = ?", [strtolower($namaBooking)]);
                }
            })
            ->when(in_array('role', $userCols, true), fn($q) => $q->whereNotIn(DB::raw('LOWER(COALESCE(role, ""))'), ['admin', 'petugas']))
            ->orderByDesc($uPk)
            ->first();

        $userId = null;
        $defaultPassword = 'password';

        if ($user) {
            $userId = $user->{$uPk};
            $updateUser = [];
            if (in_array('role', $userCols, true))        $updateUser['role'] = 'Penyewa';
            if (in_array('nomor_kamar', $userCols, true)) $updateUser['nomor_kamar'] = $nomorKamar;
            if ($uHpCol && (empty($user->{$uHpCol}) || $user->{$uHpCol} === '-') && $noHpBooking !== '-') {
                $updateUser[$uHpCol] = $noHpBooking;
            }
            if (in_array('updated_at', $userCols, true))  $updateUser['updated_at'] = $waktuSekarang;

            if (!empty($updateUser)) {
                DB::table($userTable)->where($uPk, $userId)->update($updateUser);
            }
        } elseif ($emailBooking !== '') {
            $insertUser = [];

            if (in_array('kode_penyewa', $userCols, true)) {
                $insertUser['kode_penyewa'] = 'PNY-' . strtoupper(Str::random(6));
            }
            if (in_array('username', $userCols, true)) {
                $baseUsername = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) strstr($emailBooking, '@', true)));
                $baseUsername = trim((string) preg_replace('/_+/', '_', $baseUsername), '_') ?: 'penyewa';
                $kandidatUsername = $baseUsername;
                $counter = 1;
                while (DB::table($userTable)->where('username', $kandidatUsername)->exists()) {
                    $kandidatUsername = $baseUsername . '_' . $counter;
                    $counter++;
                }
                $insertUser['username'] = $kandidatUsername;
            }

            if (in_array('nama_lengkap', $userCols, true)) $insertUser['nama_lengkap'] = $namaBooking;
            if (in_array('name', $userCols, true))         $insertUser['name'] = $namaBooking;
            if (in_array('nama', $userCols, true))         $insertUser['nama'] = $namaBooking;
            if (in_array('email', $userCols, true))        $insertUser['email'] = $emailBooking;
            if (in_array('password', $userCols, true))     $insertUser['password'] = Hash::make($defaultPassword);
            if (in_array('role', $userCols, true))         $insertUser['role'] = 'Penyewa';
            if (in_array('nomor_kamar', $userCols, true))  $insertUser['nomor_kamar'] = $nomorKamar;
            if (in_array('no_telepon', $userCols, true))   $insertUser['no_telepon'] = $noHpBooking;
            if (in_array('no_hp', $userCols, true))        $insertUser['no_hp'] = $noHpBooking;
            if (in_array('no_tlp', $userCols, true))       $insertUser['no_tlp'] = $noHpBooking;
            if (in_array('created_at', $userCols, true))   $insertUser['created_at'] = $waktuSekarang;
            if (in_array('updated_at', $userCols, true))   $insertUser['updated_at'] = $waktuSekarang;

            $userId = DB::table($userTable)->insertGetId($insertUser);
        }

        if ($userId) {
            $syncBooking = [];
            if (in_array('id_pengguna', $bookingCols, true)) $syncBooking['id_pengguna'] = $userId;
            if (in_array('user_id', $bookingCols, true))     $syncBooking['user_id'] = $userId;
            if (in_array('updated_at', $bookingCols, true))  $syncBooking['updated_at'] = $waktuSekarang;
            if (!empty($syncBooking)) {
                DB::table($bookingTable)->where($bPk, $id)->update($syncBooking);
            }
        }

        if ($userId && Schema::hasTable($tagihanTable)) {
            $tCols = Schema::getColumnListing($tagihanTable);
            $fkTagihanUser = in_array('id_pengguna', $tCols, true) ? 'id_pengguna' : 'user_id';
            $sudahAdaTagihan = DB::table($tagihanTable)->where($fkTagihanUser, $userId)->exists();

            if (!$sudahAdaTagihan) {
                $tInsert = [$fkTagihanUser => $userId];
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
                DB::table($tagihanTable)->insert($tInsert);
            }
        }

        $pesanSukses = 'Booking berhasil di-ACC untuk ' . $nomorKamar . '.';
        if (!$user && $emailBooking !== '') {
            $pesanSukses .= ' Akun penyewa telah dibuat (' . $emailBooking . ') dengan password awal: ' . $defaultPassword;
        }

        return back()->with('success', $pesanSukses);
    }

    public function rejectBooking(Request $request, $id)
    {
        if ($redirect = $this->cekAksesAdmin()) {
            return $redirect;
        }

        $bookingTable = $this->tableName('booking', 'bookings');
        $bookingCols = Schema::getColumnListing($bookingTable);
        $bPk = $this->pkName($bookingTable, ['id_booking', 'id']);
        $statusCol = $this->colName($bookingTable, ['status_booking', 'status']);

        $booking = DB::table($bookingTable)->where($bPk, $id)->first();
        if (!$booking) {
            return back()->with('error', 'Data booking tidak ditemukan.');
        }

        $statusVal = $statusCol ? ($booking->{$statusCol} ?? '') : ($booking->status ?? '');
        $statusSekarang = strtolower(trim((string) $statusVal));
        if (in_array($statusSekarang, ['berhasil', 'diterima', 'disetujui', 'lunas', 'ditolak', 'rejected'], true)) {
            return back()->with('error', 'Booking sudah diproses (status: ' . $statusVal . ') dan tidak dapat ditolak ulang.');
        }

        $updateBooking = [];
        if (in_array('status_booking', $bookingCols, true)) {
            $updateBooking['status_booking'] = $this->resolveStatusValue(
                $bookingTable,
                'status_booking',
                ['Ditolak', 'Rejected', 'rejected', 'ditolak', 'Batal', 'Cancelled']
            );
        }
        if (in_array('status', $bookingCols, true)) {
            $updateBooking['status'] = $this->resolveStatusValue(
                $bookingTable,
                'status',
                ['Ditolak', 'Rejected', 'rejected', 'ditolak', 'Batal', 'Cancelled']
            );
        }

        if (in_array('catatan_admin', $bookingCols, true) && $request->filled('alasan')) {
            $updateBooking['catatan_admin'] = trim((string) $request->alasan);
        } elseif (in_array('alasan_penolakan', $bookingCols, true) && $request->filled('alasan')) {
            $updateBooking['alasan_penolakan'] = trim((string) $request->alasan);
        }

        if (in_array('updated_at', $bookingCols, true)) {
            $updateBooking['updated_at'] = \Carbon\Carbon::now();
        }

        DB::table($bookingTable)->where($bPk, $id)->update($updateBooking);

        $namaBooking = $booking->nama ?? $booking->nama_lengkap ?? $booking->name ?? 'Penyewa';
        $userTable = $this->tableName('pengguna', 'users');
        $idRef = $booking->id_pengguna ?? $booking->user_id ?? null;
        if ($idRef && Schema::hasTable($userTable)) {
            $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
            $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
            $uRow = DB::table($userTable)->where($uPk, $idRef)->first();
            if ($uRow && $uNameCol && !empty($uRow->{$uNameCol})) {
                $namaBooking = $uRow->{$uNameCol};
            }
        }

        return back()->with('success', 'Booking atas nama ' . $namaBooking . ' berhasil ditolak.');
    }

    public function destroyBooking($id)
    {
        if ($redirect = $this->cekAksesAdmin()) {
            return $redirect;
        }

        $bookingTable = $this->tableName('booking', 'bookings');
        $bPk = $this->pkName($bookingTable, ['id_booking', 'id']);

        $booking = DB::table($bookingTable)->where($bPk, $id)->first();
        if (!$booking) {
            return back()->with('error', 'Data booking tidak ditemukan.');
        }

        DB::table($bookingTable)->where($bPk, $id)->delete();

        return back()->with('success', 'Data booking berhasil dihapus dari daftar.');
    }

    public function accBooking($id)
    {
        return $this->approveBooking($id);
    }

    public function destroyPengguna($id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);

        $user = DB::table($userTable)->where($uPk, $id)->first();
        if (!$user) {
            return back()->with('error', 'Data pengguna tidak ditemukan.');
        }

        $actualId = $user->{$uPk};
        if (session('admin_id') == $actualId || session('penyewa_id') == $actualId) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang digunakan login.');
        }

        $kamarTable = $this->tableName('kamar', 'kamars');
        if (!empty($user->nomor_kamar) && Schema::hasTable($kamarTable)) {
            $kCols = Schema::getColumnListing($kamarTable);
            $kNumCol = $this->colName($kamarTable, ['nomor_kamar', 'nama_kamar', 'kamar']);
            if ($kNumCol && in_array('status', $kCols, true)) {
                DB::table($kamarTable)->where($kNumCol, $user->nomor_kamar)->update(['status' => 'Tersedia']);
            }
        }

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        if (Schema::hasTable($tagihanTable)) {
            $tCols = Schema::getColumnListing($tagihanTable);
            if (in_array('id_pengguna', $tCols, true)) DB::table($tagihanTable)->where('id_pengguna', $actualId)->delete();
            if (in_array('user_id', $tCols, true))     DB::table($tagihanTable)->where('user_id', $actualId)->delete();
        }

        $bookingTable = $this->tableName('booking', 'bookings');
        if (Schema::hasTable($bookingTable)) {
            $bCols = Schema::getColumnListing($bookingTable);
            DB::table($bookingTable)->where(function ($q) use ($bCols, $actualId, $user) {
                $hasCond = false;
                if (in_array('id_pengguna', $bCols, true)) {
                    $q->where('id_pengguna', $actualId);
                    $hasCond = true;
                }
                if (in_array('user_id', $bCols, true)) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}('user_id', $actualId);
                    $hasCond = true;
                }
                if (in_array('email', $bCols, true) && !empty($user->email)) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}('email', $user->email);
                }
            })->delete();
        }

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        if (Schema::hasTable($pengaduanTable)) {
            $pCols = Schema::getColumnListing($pengaduanTable);
            if (in_array('id_pengguna', $pCols, true)) DB::table($pengaduanTable)->where('id_pengguna', $actualId)->delete();
            if (in_array('user_id', $pCols, true))     DB::table($pengaduanTable)->where('user_id', $actualId)->delete();
        }

        DB::table($userTable)->where($uPk, $actualId)->delete();

        return back()->with('success', 'Data pengguna dan seluruh riwayat booking/tagihannya berhasil dihapus.');
    }

    // ==========================================
    // PENGADUAN, LOGIN GOOGLE, DASHBOARD, TAGIHAN & CHAT
    // ==========================================

    public function pengaduanIndex()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();

        if (!$user || strtolower((string) ($user->role ?? '')) !== 'penyewa' || empty($user->nomor_kamar)) {
            return redirect()->route('penyewa.dashboard');
        }

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $pCols = Schema::getColumnListing($pengaduanTable);
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';

        $pengaduans = DB::table($pengaduanTable)
            ->leftJoin($userTable, "{$pengaduanTable}.{$fkUser}", '=', "{$userTable}.{$uPk}")
            ->select("{$pengaduanTable}.*", DB::raw($uNameCol ? "{$userTable}.{$uNameCol} as pelapor" : "'Penyewa' as pelapor"))
            ->where("{$pengaduanTable}.{$fkUser}", $userId)
            ->orderByDesc("{$pengaduanTable}.{$pPk}")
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

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();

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
            $kategoriFinal = $kategoriLainnyaInput !== '' ? 'Lainnya: ' . $kategoriLainnyaInput : 'Lainnya';
            $prioritasFinal = 'Sedang';
        } else {
            $kategoriCocok = collect($daftarKategori)->first(
                fn($item) => strcasecmp(trim((string) ($item['nama'] ?? '')), $kategoriInput) === 0
            );
            $kategoriFinal = $kategoriCocok['nama'] ?? $kategoriInput;
            $prioritasFinal = $kategoriCocok['prioritas_default'] ?? 'Sedang';
        }

        $lokasi = $request->lokasi ?? $request->nomor_kamar ?? ($user->nomor_kamar ?? '-');

        $fotoPath = null;
        if ($request->hasFile('foto_kerusakan')) {
            $fotoPath = $request->file('foto_kerusakan')->store('pengaduan', 'public');
        } elseif ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('pengaduan', 'public');
        }

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $cols = Schema::getColumnListing($pengaduanTable);
        $insert = [];

        if (in_array('id_pengguna', $cols, true))    $insert['id_pengguna'] = $userId;
        if (in_array('user_id', $cols, true))        $insert['user_id'] = $userId;
        if (in_array('kategori', $cols, true))       $insert['kategori'] = $kategoriFinal;
        if (in_array('lokasi', $cols, true))         $insert['lokasi'] = $lokasi;
        if (in_array('deskripsi', $cols, true))      $insert['deskripsi'] = $request->deskripsi;
        if (in_array('status', $cols, true))         $insert['status'] = 'Belum diperbaiki';
        if (in_array('nomor_kamar', $cols, true))    $insert['nomor_kamar'] = $lokasi;
        if (in_array('prioritas', $cols, true))      $insert['prioritas'] = $prioritasFinal;
        if (in_array('foto_kerusakan', $cols, true)) $insert['foto_kerusakan'] = $fotoPath;
        if (in_array('created_at', $cols, true))     $insert['created_at'] = now();
        if (in_array('updated_at', $cols, true))     $insert['updated_at'] = now();

        DB::table($pengaduanTable)->insert($insert);

        return redirect('/pengaduan?tab=update')
            ->with('success', 'Pengaduan berhasil dikirim dan sedang menunggu penanganan petugas.');
    }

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

    public function processLogin(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:Admin,Petugas,Penyewa',
            'email' => 'required|email',
            'password' => 'required|string',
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

        $userTable = $this->tableName('pengguna', 'users');
        $userCols = Schema::getColumnListing($userTable);
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);

        $user = DB::table($userTable)->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();

        if ($user && in_array($user->role ?? '', ['Admin', 'Petugas'], true)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun ini terdaftar sebagai ' . $user->role . '. Silakan login melalui portal ' . $user->role . '.',
            ]);
        }

        $bookingTable = $this->tableName('booking', 'bookings');
        $bCols = Schema::hasTable($bookingTable) ? Schema::getColumnListing($bookingTable) : [];
        $bPk = $this->pkName($bookingTable, ['id_booking', 'id']);
        $bStatusCol = $this->colName($bookingTable, ['status_booking', 'status']);

        $bookingAcc = null;
        if (Schema::hasTable($bookingTable) && in_array('email', $bCols, true) && $bStatusCol) {
            $bookingAcc = DB::table($bookingTable)
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->whereRaw("LOWER(TRIM(COALESCE({$bStatusCol}, ''))) = 'berhasil'")
                ->orderByDesc($bPk)
                ->first();
        }

        if ($user) {
            $updateData = [];
            if ($uNameCol && empty($user->{$uNameCol})) $updateData[$uNameCol] = $namaGoogle;
            if (in_array('updated_at', $userCols, true)) $updateData['updated_at'] = now();

            if ($bookingAcc && ($user->role ?? '') === 'Calon Penyewa' && in_array('role', $userCols, true)) {
                $updateData['role'] = 'Penyewa';
                if (in_array('nomor_kamar', $userCols, true) && empty($user->nomor_kamar)) {
                    $updateData['nomor_kamar'] = $this->cariKamarKosong();
                }
            }

            if (!empty($updateData)) {
                DB::table($userTable)->where($uPk, $user->{$uPk})->update($updateData);
            }
            $user = DB::table($userTable)->where($uPk, $user->{$uPk})->first();
        } else {
            $roleAwal = $bookingAcc ? 'Penyewa' : 'Calon Penyewa';
            $kamarAwal = $bookingAcc ? $this->cariKamarKosong() : null;

            $insertData = [];
            if (in_array('kode_penyewa', $userCols, true)) $insertData['kode_penyewa'] = 'PNY-' . strtoupper(Str::random(6));
            if (in_array('nama_lengkap', $userCols, true)) $insertData['nama_lengkap'] = $namaGoogle;
            if (in_array('name', $userCols, true))         $insertData['name'] = $namaGoogle;
            if (in_array('username', $userCols, true))     $insertData['username'] = explode('@', $email)[0] . rand(10, 99);
            if (in_array('email', $userCols, true))        $insertData['email'] = $email;
            if (in_array('no_telepon', $userCols, true))   $insertData['no_telepon'] = $bookingAcc->no_hp ?? '-';
            if (in_array('no_hp', $userCols, true))        $insertData['no_hp'] = $bookingAcc->no_hp ?? '-';
            if (in_array('role', $userCols, true))         $insertData['role'] = $roleAwal;
            if (in_array('nomor_kamar', $userCols, true))  $insertData['nomor_kamar'] = $kamarAwal;
            if (in_array('password', $userCols, true))     $insertData['password'] = Hash::make(Str::random(24));
            if (in_array('created_at', $userCols, true))   $insertData['created_at'] = now();

            $id = DB::table($userTable)->insertGetId($insertData);
            $user = DB::table($userTable)->where($uPk, $id)->first();
        }

        return $this->loginAsPenyewa($user);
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

    public function adminDashboard()
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $userTable = $this->tableName('pengguna', 'users');
        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $tagihanTable = $this->tableName('tagihan', 'tagihans');

        $uCols = Schema::getColumnListing($userTable);
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);

        $pCols = Schema::getColumnListing($pengaduanTable);
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkPUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';

        $totalPengguna = DB::table($userTable)->count();
        $totalPengaduan = DB::table($pengaduanTable)->count();
        $totalKerusakan = in_array('status', $pCols, true)
            ? DB::table($pengaduanTable)->where('status', '!=', 'Selesai')->count()
            : $totalPengaduan;

        $totalKapasitasKamar = 15;
        $kamarTerisi = 0;
        if (in_array('nomor_kamar', $uCols, true)) {
            $qTerisi = DB::table($userTable)->whereNotNull('nomor_kamar')->where('nomor_kamar', '!=', '');
            if (in_array('role', $uCols, true)) {
                $qTerisi->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa']);
            }
            $kamarTerisi = $qTerisi->distinct('nomor_kamar')->count('nomor_kamar');
        }
        $kamarTersedia = max(0, $totalKapasitasKamar - $kamarTerisi);

        $tStatusCol = $this->colName($tagihanTable, ['status_pembayaran', 'status']);
        $totalTransaksi = 0;
        if (Schema::hasTable($tagihanTable)) {
            $totalTransaksi = $tStatusCol
                ? DB::table($tagihanTable)->where($tStatusCol, 'Lunas')->count()
                : DB::table($tagihanTable)->count();
        }

        $pengaduanTerbaru = DB::table($pengaduanTable)
            ->leftJoin($userTable, "{$pengaduanTable}.{$fkPUser}", '=', "{$userTable}.{$uPk}")
            ->select("{$pengaduanTable}.*", DB::raw($uNameCol ? "COALESCE({$userTable}.{$uNameCol}, 'Penyewa') as pelapor" : "'Penyewa' as pelapor"))
            ->orderByDesc("{$pengaduanTable}.{$pPk}")
            ->limit(6)
            ->get()
            ->map(function ($item) {
                $item->user = (object)['name' => $item->pelapor];
                return $item;
            });

        $kategoriCounts = in_array('kategori', $pCols, true)
            ? DB::table($pengaduanTable)->select('kategori', DB::raw('count(*) as total'))->groupBy('kategori')->pluck('total', 'kategori')->toArray()
            : [];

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

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $userTable = $this->tableName('pengguna', 'users');
        $pCols = Schema::getColumnListing($pengaduanTable);
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkPUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);

        $totalPengelolaan = DB::table($pengaduanTable)->count();
        $dalamProses = in_array('status', $pCols, true)
            ? DB::table($pengaduanTable)->whereIn('status', ['Dalam Perbaikan', 'Sedang diperbaiki'])->count()
            : 0;
        $menunggu = in_array('status', $pCols, true)
            ? DB::table($pengaduanTable)->where('status', 'Belum diperbaiki')->count()
            : 0;

        $pengaduanTerbaru = DB::table($pengaduanTable)
            ->leftJoin($userTable, "{$pengaduanTable}.{$fkPUser}", '=', "{$userTable}.{$uPk}")
            ->select("{$pengaduanTable}.*", DB::raw($uNameCol ? "COALESCE({$userTable}.{$uNameCol}, 'Penyewa') as pelapor" : "'Penyewa' as pelapor"))
            ->orderByDesc("{$pengaduanTable}.{$pPk}")
            ->limit(6)
            ->get();

        $kategoriCounts = in_array('kategori', $pCols, true)
            ? DB::table($pengaduanTable)->select('kategori', DB::raw('count(*) as total'))->groupBy('kategori')->pluck('total', 'kategori')->toArray()
            : [];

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

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();
        if (!$user) {
            return redirect()->route('login');
        }
        $user->id = $user->id ?? $user->{$uPk};
        $user->name = $user->name ?? ($user->nama_lengkap ?? $user->username ?? 'Penyewa');

        $bookingTable = $this->tableName('booking', 'bookings');
        $bCols = Schema::hasTable($bookingTable) ? Schema::getColumnListing($bookingTable) : [];
        $bPk = $this->pkName($bookingTable, ['id_booking', 'id']);
        $bookingTerakhir = null;
        if (Schema::hasTable($bookingTable) && in_array('email', $bCols, true) && !empty($user->email)) {
            $bookingTerakhir = DB::table($bookingTable)->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($user->email))])->orderByDesc($bPk)->first();
        }

        $sudahPenyewa = strtolower((string) ($user->role ?? '')) === 'penyewa' && !empty($user->nomor_kamar);

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $pCols = Schema::hasTable($pengaduanTable) ? Schema::getColumnListing($pengaduanTable) : [];
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkPUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $tCols = Schema::hasTable($tagihanTable) ? Schema::getColumnListing($tagihanTable) : [];
        $tPk = $this->pkName($tagihanTable, ['id_tagihan', 'id']);
        $fkTUser = in_array('id_pengguna', $tCols, true) ? 'id_pengguna' : 'user_id';

        $pengaduanSaya = ($sudahPenyewa && Schema::hasTable($pengaduanTable))
            ? DB::table($pengaduanTable)->where($fkPUser, $userId)->orderByDesc($pPk)->get()
            : collect();

        $tagihan = ($sudahPenyewa && Schema::hasTable($tagihanTable))
            ? DB::table($tagihanTable)->where($fkTUser, $userId)->orderByDesc($tPk)->get()
            : collect();

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        $pengumumans = collect();
        if (Schema::hasTable($pengumumanTable)) {
            $pgCols = Schema::getColumnListing($pengumumanTable);
            $pgPk = $this->pkName($pengumumanTable, ['id_pengumuman', 'id']);
            $qPg = DB::table($pengumumanTable);
            if (in_array('user_id', $pgCols, true)) {
                $qPg->where(fn($q) => $q->whereNull('user_id')->orWhere('user_id', $userId));
            }
            $pengumumans = $qPg->orderByDesc($pgPk)->get();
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

    public function penyewaTagihan()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();
        if (!$user) {
            return redirect()->route('login');
        }
        $user->id = $user->id ?? $user->{$uPk};
        $user->name = $user->name ?? ($user->nama_lengkap ?? $user->username ?? 'Penyewa');

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $tCols = Schema::getColumnListing($tagihanTable);
        $tPk = $this->pkName($tagihanTable, ['id_tagihan', 'id']);
        $fkTUser = in_array('id_pengguna', $tCols, true) ? 'id_pengguna' : 'user_id';

        $riwayatTagihan = DB::table($tagihanTable)->where($fkTUser, $userId)->orderByDesc($tPk)->get();

        if ($riwayatTagihan->isEmpty() && Schema::hasTable($tagihanTable)) {
            $insert = [$fkTUser => $userId];
            if (in_array('nomor_kamar', $tCols, true))       $insert['nomor_kamar'] = $user->nomor_kamar ?? 'Kamar 1';
            if (in_array('bulan_tagihan', $tCols, true))     $insert['bulan_tagihan'] = now()->translatedFormat('F Y');
            if (in_array('bulan', $tCols, true))             $insert['bulan'] = now()->translatedFormat('F Y');
            if (in_array('jumlah', $tCols, true))            $insert['jumlah'] = 1300000;
            if (in_array('nominal', $tCols, true))           $insert['nominal'] = 1300000;
            if (in_array('jatuh_tempo', $tCols, true))       $insert['jatuh_tempo'] = now()->addMonth()->format('Y-m-d');
            if (in_array('metode_pembayaran', $tCols, true)) $insert['metode_pembayaran'] = 'Midtrans';
            if (in_array('status_pembayaran', $tCols, true)) $insert['status_pembayaran'] = 'Belum Lunas';
            if (in_array('status', $tCols, true))            $insert['status'] = 'Belum Lunas';
            if (in_array('created_at', $tCols, true))        $insert['created_at'] = now();
            if (in_array('updated_at', $tCols, true))        $insert['updated_at'] = now();

            DB::table($tagihanTable)->insert($insert);
            $riwayatTagihan = DB::table($tagihanTable)->where($fkTUser, $userId)->orderByDesc($tPk)->get();
        }

        $tagihanAktif = $riwayatTagihan->first(function ($item) {
            $st = $item->status_pembayaran ?? $item->status ?? 'Belum Lunas';
            return $st !== 'Lunas';
        }) ?? $riwayatTagihan->first();

        return view('penyewa.tagihan', compact('user', 'tagihanAktif', 'riwayatTagihan'));
    }

    public function tagihanPenyewa()
    {
        return $this->penyewaTagihan();
    }

    public function buatTagihanBulanDepan()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $tCols = Schema::getColumnListing($tagihanTable);
        $fkTUser = in_array('id_pengguna', $tCols, true) ? 'id_pengguna' : 'user_id';
        $stCol = $this->colName($tagihanTable, ['status_pembayaran', 'status']);

        $masihBelumLunas = DB::table($tagihanTable)
            ->where($fkTUser, $userId)
            ->when($stCol, fn($q) => $q->where($stCol, '!=', 'Lunas'))
            ->exists();

        if ($masihBelumLunas) {
            return back()->with('error_msg', 'Selesaikan pembayaran tagihan aktif terlebih dahulu sebelum membuat tagihan bulan berikutnya.');
        }

        $jumlahTagihan = DB::table($tagihanTable)->where($fkTUser, $userId)->count();
        $bulanDepan = now()->addMonths($jumlahTagihan);

        $insert = [$fkTUser => $userId];
        if (in_array('nomor_kamar', $tCols, true))       $insert['nomor_kamar'] = $user->nomor_kamar ?? 'Kamar 1';
        if (in_array('bulan_tagihan', $tCols, true))     $insert['bulan_tagihan'] = $bulanDepan->translatedFormat('F Y');
        if (in_array('bulan', $tCols, true))             $insert['bulan'] = $bulanDepan->translatedFormat('F Y');
        if (in_array('jumlah', $tCols, true))            $insert['jumlah'] = 1300000;
        if (in_array('nominal', $tCols, true))           $insert['nominal'] = 1300000;
        if (in_array('jatuh_tempo', $tCols, true))       $insert['jatuh_tempo'] = $bulanDepan->copy()->addMonth()->format('Y-m-d');
        if (in_array('metode_pembayaran', $tCols, true)) $insert['metode_pembayaran'] = 'Midtrans';
        if (in_array('status_pembayaran', $tCols, true)) $insert['status_pembayaran'] = 'Belum Lunas';
        if (in_array('status', $tCols, true))            $insert['status'] = 'Belum Lunas';
        if (in_array('created_at', $tCols, true))        $insert['created_at'] = now();
        if (in_array('updated_at', $tCols, true))        $insert['updated_at'] = now();

        DB::table($tagihanTable)->insert($insert);

        return back()->with('success', 'Tagihan sewa bulan ' . $bulanDepan->translatedFormat('F Y') . ' berhasil dibuat! Silakan bayar via Midtrans.');
    }

    public function createMidtransToken($id)
    {
        $userId = session('penyewa_id');
        if (!$userId) {
            return response()->json(['message' => 'Sesi login telah habis, silakan login ulang.'], 401);
        }

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();
        if (!$user) {
            return response()->json(['message' => 'Akun pengguna tidak ditemukan.'], 404);
        }

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $tCols = Schema::getColumnListing($tagihanTable);
        $tPk = $this->pkName($tagihanTable, ['id_tagihan', 'id']);
        $fkTUser = in_array('id_pengguna', $tCols, true) ? 'id_pengguna' : 'user_id';

        $tagihan = DB::table($tagihanTable)->where($tPk, $id)->where($fkTUser, $userId)->first();
        if (!$tagihan) {
            return response()->json(['message' => 'Data tagihan tidak ditemukan.'], 404);
        }

        $nominal = (int) ($tagihan->nominal ?? $tagihan->jumlah ?? $tagihan->total ?? 0);
        if ($nominal <= 0) {
            return response()->json(['message' => 'Nominal tagihan tidak valid (0).'], 400);
        }

        $emailRaw = trim((string) ($user->email ?? ''));
        $emailValid = filter_var($emailRaw, FILTER_VALIDATE_EMAIL)
            ? $emailRaw
            : (filter_var(trim((string) (session('penyewa_email') ?? '')), FILTER_VALIDATE_EMAIL)
                ? trim((string) session('penyewa_email'))
                : 'penyewa' . $userId . '@kost.local');

        $orderId = 'INV-' . $id . '-' . time();
        $serverKey = config('services.midtrans.server_key');
        $isProduction = filter_var(config('services.midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);

        $snapUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $namaUser = trim((string) ($user->nama_lengkap ?? $user->name ?? $user->username ?? 'Penyewa'));
        if ($namaUser === '') {
            $namaUser = 'Penyewa';
        }

        $hpRaw = preg_replace('/[^0-9+]/', '', (string) ($user->no_telepon ?? $user->no_hp ?? ''));
        $hpUser = strlen($hpRaw) >= 8 ? $hpRaw : '081234567890';

        $response = Http::withBasicAuth($serverKey, '')
            ->withoutVerifying()
            ->acceptJson()
            ->post($snapUrl, [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $nominal,
                ],
                'customer_details' => [
                    'first_name' => $namaUser,
                    'email' => $emailValid,
                    'phone' => $hpUser,
                ],
                'item_details' => [[
                    'id' => 'SEWA-' . $id,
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

        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $cols = Schema::getColumnListing($tagihanTable);
        $tPk = $this->pkName($tagihanTable, ['id_tagihan', 'id']);
        $fkTUser = in_array('id_pengguna', $cols, true) ? 'id_pengguna' : 'user_id';

        $update = [];
        if (in_array('status_pembayaran', $cols, true)) $update['status_pembayaran'] = 'Lunas';
        if (in_array('status', $cols, true))            $update['status'] = 'Lunas';
        if (in_array('metode_pembayaran', $cols, true)) $update['metode_pembayaran'] = strtoupper($request->payment_type ?? 'MIDTRANS');
        if (in_array('tanggal_bayar', $cols, true))     $update['tanggal_bayar'] = now();
        if (in_array('updated_at', $cols, true))        $update['updated_at'] = now();

        DB::table($tagihanTable)->where($tPk, $id)->where($fkTUser, $userId)->update($update);

        return response()->json(['status' => 'ok']);
    }

    public function updateStatusPembayaran(Request $request, $id)
    {
        $tagihanTable = $this->tableName('tagihan', 'tagihans');
        $cols = Schema::getColumnListing($tagihanTable);
        $tPk = $this->pkName($tagihanTable, ['id_tagihan', 'id']);

        $update = [];
        if (in_array('status_pembayaran', $cols, true)) $update['status_pembayaran'] = 'Lunas';
        if (in_array('status', $cols, true))            $update['status'] = 'Lunas';
        if (in_array('metode_pembayaran', $cols, true) && $request->filled('metode')) {
            $update['metode_pembayaran'] = $request->metode;
        }
        if (in_array('tanggal_bayar', $cols, true))     $update['tanggal_bayar'] = now();
        if (in_array('updated_at', $cols, true))        $update['updated_at'] = now();

        DB::table($tagihanTable)->where($tPk, $id)->update($update);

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

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();
        if (!$user || strtolower(trim($user->role ?? '')) !== 'penyewa') {
            return redirect()->route('sewa')
                ->with('info', 'Fitur pengaduan hanya dapat diakses setelah pengajuan sewa Anda di-ACC Admin.');
        }

        $tab = $request->query('tab', 'form');
        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $pCols = Schema::hasTable($pengaduanTable) ? Schema::getColumnListing($pengaduanTable) : [];
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkPUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';

        $riwayatPengaduan = Schema::hasTable($pengaduanTable)
            ? DB::table($pengaduanTable)->where($fkPUser, $userId)->orderByDesc($pPk)->get()
            : collect();

        $pengaduans = $riwayatPengaduan;

        return view('penyewa.pengaduan', compact('user', 'tab', 'riwayatPengaduan', 'pengaduans'));
    }

    public function adminPengumuman()
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        $pgPk = $this->pkName($pengumumanTable, ['id_pengumuman', 'id']);

        $pengumumans = Schema::hasTable($pengumumanTable)
            ? DB::table($pengumumanTable)->orderByDesc($pgPk)->get()
            : collect();

        return View::file(
            resource_path('views/admin/pesan.pengumuman.blade.php'),
            compact('pengumumans')
        );
    }

    public function storePengumuman(Request $request)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'kategori' => 'nullable|string',
        ]);

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        $cols = Schema::getColumnListing($pengumumanTable);
        $insert = [];

        if (in_array('user_id', $cols, true))     $insert['user_id'] = null;
        if (in_array('judul', $cols, true))       $insert['judul'] = $request->judul;
        if (in_array('isi', $cols, true))         $insert['isi'] = $request->isi;
        if (in_array('kategori', $cols, true))    $insert['kategori'] = $request->kategori ?: 'Info Umum';
        if (in_array('dibuat_oleh', $cols, true)) $insert['dibuat_oleh'] = session('admin_name') ?? session('user_name') ?? 'Admin';
        if (in_array('created_at', $cols, true))  $insert['created_at'] = now();
        if (in_array('updated_at', $cols, true))  $insert['updated_at'] = now();

        DB::table($pengumumanTable)->insert($insert);

        return back()->with('success', 'Pengumuman umum berhasil dipublikasikan ke seluruh penyewa!');
    }

    public function destroyPengumuman($id)
    {
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        $pgPk = $this->pkName($pengumumanTable, ['id_pengumuman', 'id']);

        DB::table($pengumumanTable)->where($pgPk, $id)->delete();

        return back()->with('success', 'Pengumuman / pesan berhasil dihapus.');
    }

    public function booking()
    {
        $userTable = $this->tableName('pengguna', 'users');
        $bookingTable = $this->tableName('booking', 'bookings');

        $uCols = Schema::getColumnListing($userTable);
        $kamarUser = [];
        if (in_array('nomor_kamar', $uCols, true)) {
            $qU = DB::table($userTable)->whereNotNull('nomor_kamar')->where('nomor_kamar', '!=', '');
            if (in_array('role', $uCols, true)) {
                $qU->whereRaw('LOWER(COALESCE(role, "")) = ?', ['penyewa']);
            }
            $kamarUser = $qU->pluck('nomor_kamar')->toArray();
        }

        $bCols = Schema::hasTable($bookingTable) ? Schema::getColumnListing($bookingTable) : [];
        $bStatusCol = $this->colName($bookingTable, ['status_booking', 'status']);
        $kamarBooking = [];
        if (Schema::hasTable($bookingTable) && in_array('nomor_kamar', $bCols, true)) {
            $qB = DB::table($bookingTable)->whereNotNull('nomor_kamar')->where('nomor_kamar', '!=', '');
            if ($bStatusCol) {
                $qB->whereIn(DB::raw("LOWER(TRIM(COALESCE({$bStatusCol}, '')))"), ['berhasil', 'diterima', 'disetujui', 'menunggu', 'pending']);
            }
            $kamarBooking = $qB->pluck('nomor_kamar')->toArray();
        }

        $kamarTerpakai = array_unique(array_merge($kamarUser, $kamarBooking));

        return view('booking', compact('kamarTerpakai'));
    }

    public function penyewaPesanPengumuman()
    {
        if ($redirect = $this->cekAksesPenyewa()) return $redirect;

        $userId = session('penyewa_id');
        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, $userId)->first();

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        $pengumumans = collect();
        if (Schema::hasTable($pengumumanTable)) {
            $pgCols = Schema::getColumnListing($pengumumanTable);
            $pgPk = $this->pkName($pengumumanTable, ['id_pengumuman', 'id']);
            $qPg = DB::table($pengumumanTable);
            if (in_array('user_id', $pgCols, true)) {
                $qPg->where(fn($q) => $q->whereNull('user_id')->orWhere('user_id', $userId));
            }
            $pengumumans = $qPg->orderByDesc($pgPk)->get();
        }

        $pesans = collect();
        if (Schema::hasTable('pesans')) {
            $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
            $uCols = Schema::getColumnListing($userTable);
            $query = DB::table('pesans')
                ->leftJoin($userTable, 'pesans.pengirim_id', '=', "{$userTable}.{$uPk}")
                ->select(
                    'pesans.*',
                    DB::raw($uNameCol ? "{$userTable}.{$uNameCol} as nama_pengirim" : "'Pengguna' as nama_pengirim"),
                    DB::raw(in_array('role', $uCols, true) ? "{$userTable}.role as role_pengirim" : "NULL as role_pengirim"),
                    DB::raw(in_array('nomor_kamar', $uCols, true) ? "{$userTable}.nomor_kamar" : "NULL as nomor_kamar")
                )
                ->orderBy('pesans.id', 'asc');

            if (Schema::hasColumn('pesans', 'pengirim_id') && Schema::hasColumn('pesans', 'penerima_id')) {
                $query->where(fn($q) => $q->where('pesans.pengirim_id', $userId)->orWhere('pesans.penerima_id', $userId));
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

        $request->validate(['pesan' => 'required|string']);

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $user = DB::table($userTable)->where($uPk, session('penyewa_id'))->first();
        $namaUser = $user->nama_lengkap ?? $user->name ?? $user->username ?? 'Penyewa';

        if (Schema::hasTable('pesans')) {
            $data = ['created_at' => now()];
            if (Schema::hasColumn('pesans', 'pengirim_id')) $data['pengirim_id'] = $user->{$uPk};
            if (Schema::hasColumn('pesans', 'penerima_id')) {
                $petugas = DB::table($userTable)->whereRaw('LOWER(role) = ?', ['petugas'])->first()
                    ?? DB::table($userTable)->whereRaw('LOWER(role) = ?', ['admin'])->first();
                $data['penerima_id'] = $petugas->{$uPk} ?? 1;
            }
            if (Schema::hasColumn('pesans', 'user_id')) $data['user_id'] = $user->{$uPk};
            if (Schema::hasColumn('pesans', 'subjek'))  $data['subjek'] = 'Pesan dari ' . $namaUser . ' (' . ($user->nomor_kamar ?? 'Kamar 1') . ')';
            if (Schema::hasColumn('pesans', 'nama'))    $data['nama'] = $namaUser . ' (' . ($user->nomor_kamar ?? 'Kamar 1') . ')';

            if (Schema::hasColumn('pesans', 'isi_pesan'))     $data['isi_pesan'] = $request->pesan;
            elseif (Schema::hasColumn('pesans', 'isi'))      $data['isi'] = $request->pesan;
            elseif (Schema::hasColumn('pesans', 'pesan'))    $data['pesan'] = $request->pesan;

            DB::table('pesans')->insert($data);
        }

        return redirect()->route('penyewa.pesan_pengumuman');
    }

    public function petugasVerifikasi($id = null)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $userTable = $this->tableName('pengguna', 'users');
        $pCols = Schema::getColumnListing($pengaduanTable);
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkPUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
        $uCols = Schema::getColumnListing($userTable);

        $semuaPengaduan = DB::table($pengaduanTable)
            ->leftJoin($userTable, "{$pengaduanTable}.{$fkPUser}", '=', "{$userTable}.{$uPk}")
            ->select(
                "{$pengaduanTable}.*",
                "{$pengaduanTable}.{$pPk} as id",
                DB::raw($uNameCol ? "COALESCE({$userTable}.{$uNameCol}, 'Penyewa') as pelapor" : "'Penyewa' as pelapor"),
                DB::raw(in_array('nomor_kamar', $uCols, true) ? "COALESCE({$userTable}.nomor_kamar, '-') as nomor_kamar" : "'-' as nomor_kamar")
            )
            ->orderByDesc("{$pengaduanTable}.{$pPk}")
            ->get();

        $detail = $id ? $semuaPengaduan->where('id', $id)->first() : $semuaPengaduan->first();

        return view('petugas.verifikasi', compact('detail', 'semuaPengaduan'));
    }

    public function petugasUpdateVerifikasi(Request $request, $id)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $statusFix = ($request->status === 'Sedang diperbaiki') ? 'Dalam Perbaikan' : $request->status;

        $dataUpdate = [
            'status' => $statusFix,
            'prioritas' => $request->prioritas ?? 'Sedang',
            'updated_at' => now(),
        ];

        $isiTanggapan = $request->tanggapan_petugas ?? $request->tanggapan ?? $request->catatan;
        if (Schema::hasColumn($pengaduanTable, 'tanggapan_petugas')) $dataUpdate['tanggapan_petugas'] = $isiTanggapan;
        if (Schema::hasColumn($pengaduanTable, 'tanggapan'))         $dataUpdate['tanggapan'] = $isiTanggapan;

        if ($request->hasFile('bukti_perbaikan')) {
            $path = $request->file('bukti_perbaikan')->store('bukti_perbaikan', 'public');
            if (Schema::hasColumn($pengaduanTable, 'bukti_perbaikan')) {
                $dataUpdate['bukti_perbaikan'] = $path;
            }
        }

        DB::table($pengaduanTable)->where($pPk, $id)->update($dataUpdate);

        return redirect()->route('petugas.riwayat')->with('success', 'Status dan verifikasi pengaduan berhasil disimpan!');
    }

    public function petugasRiwayat(Request $request)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $userTable = $this->tableName('pengguna', 'users');
        $pCols = Schema::getColumnListing($pengaduanTable);
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $fkPUser = in_array('id_pengguna', $pCols, true) ? 'id_pengguna' : 'user_id';
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);
        $uCols = Schema::getColumnListing($userTable);

        $query = DB::table($pengaduanTable)
            ->leftJoin($userTable, "{$pengaduanTable}.{$fkPUser}", '=', "{$userTable}.{$uPk}")
            ->select(
                "{$pengaduanTable}.*",
                "{$pengaduanTable}.{$pPk} as id",
                DB::raw($uNameCol ? "COALESCE({$userTable}.{$uNameCol}, 'Penyewa') as pelapor" : "'Penyewa' as pelapor"),
                DB::raw(in_array('nomor_kamar', $uCols, true) ? "COALESCE({$userTable}.nomor_kamar, '-') as nomor_kamar" : "'-' as nomor_kamar")
            )
            ->orderByDesc("{$pengaduanTable}.{$pPk}");

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $userTable, $uNameCol, $pengaduanTable, $pCols) {
                $hasCond = false;
                if ($uNameCol) {
                    $q->where("{$userTable}.{$uNameCol}", 'like', "%{$search}%");
                    $hasCond = true;
                }
                if (in_array('kategori', $pCols, true)) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}("{$pengaduanTable}.kategori", 'like', "%{$search}%");
                    $hasCond = true;
                }
                if (in_array('lokasi', $pCols, true)) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}("{$pengaduanTable}.lokasi", 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status') && $request->status !== 'Semua Status' && in_array('status', $pCols, true)) {
            $query->where("{$pengaduanTable}.status", $request->status);
        }

        $riwayat = $query->get();

        return view('petugas.riwayat', compact('riwayat'));
    }

    public function petugasUpdateStatusCepat(Request $request, $id)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $pengaduanTable = $this->tableName('pengaduan', 'pengaduans');
        $pPk = $this->pkName($pengaduanTable, ['id_pengaduan', 'id']);
        $statusFix = ($request->status === 'Sedang diperbaiki') ? 'Dalam Perbaikan' : $request->status;

        DB::table($pengaduanTable)->where($pPk, $id)->update([
            'status' => $statusFix,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status penanganan berhasil diperbarui!');
    }

    public function petugasPesanPengumuman(Request $request)
    {
        if ($redirect = $this->cekAksesPetugas()) return $redirect;

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);
        $uCols = Schema::getColumnListing($userTable);
        $uNameCol = $this->colName($userTable, ['nama_lengkap', 'name', 'nama', 'username']);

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

        $daftarPenyewa = DB::table($userTable)
            ->where(function ($q) use ($chatUserIds, $uCols, $uPk) {
                $hasCond = false;
                if (in_array('role', $uCols, true)) {
                    $q->whereRaw('LOWER(role) = ?', ['penyewa']);
                    $hasCond = true;
                }
                if (!empty($chatUserIds)) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}(function ($sub) use ($chatUserIds, $uCols, $uPk) {
                        $sub->whereIn($uPk, $chatUserIds);
                        if (in_array('role', $uCols, true)) {
                            $sub->whereNotIn(DB::raw('LOWER(COALESCE(role, ""))'), ['petugas', 'admin']);
                        }
                    });
                }
            })
            ->orderByDesc($uPk)
            ->get()
            ->map(function ($row) use ($uPk, $uNameCol) {
                $row->id = $row->id ?? $row->{$uPk};
                $row->name = $row->name ?? ($uNameCol ? ($row->{$uNameCol} ?? 'Penyewa') : 'Penyewa');
                return $row;
            });

        $activePenyewaId = $request->query('penyewa_id') ?? ($daftarPenyewa->first()->id ?? null);
        $activePenyewa = $activePenyewaId ? $daftarPenyewa->where('id', $activePenyewaId)->first() : null;

        $chatMessages = collect();
        if (Schema::hasTable('pesans') && $activePenyewa) {
            $query = DB::table('pesans')
                ->leftJoin($userTable, 'pesans.pengirim_id', '=', "{$userTable}.{$uPk}")
                ->select(
                    'pesans.*',
                    DB::raw($uNameCol ? "{$userTable}.{$uNameCol} as nama_pengirim" : "'Pengguna' as nama_pengirim"),
                    DB::raw(in_array('role', $uCols, true) ? "{$userTable}.role as role_pengirim" : "NULL as role_pengirim"),
                    DB::raw(in_array('nomor_kamar', $uCols, true) ? "{$userTable}.nomor_kamar" : "NULL as nomor_kamar")
                )
                ->orderBy('pesans.id', 'asc');

            $query->where(function ($q) use ($activePenyewa) {
                $hasCond = false;
                if (Schema::hasColumn('pesans', 'pengirim_id')) {
                    $q->where('pesans.pengirim_id', $activePenyewa->id);
                    $hasCond = true;
                }
                if (Schema::hasColumn('pesans', 'penerima_id')) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}('pesans.penerima_id', $activePenyewa->id);
                    $hasCond = true;
                }
                if (Schema::hasColumn('pesans', 'user_id')) {
                    $method = $hasCond ? 'orWhere' : 'where';
                    $q->{$method}('pesans.user_id', $activePenyewa->id);
                }
            });

            $chatMessages = $query->get();
        }

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        $pgPk = $this->pkName($pengumumanTable, ['id_pengumuman', 'id']);
        $pengumumans = Schema::hasTable($pengumumanTable)
            ? DB::table($pengumumanTable)->orderByDesc($pgPk)->get()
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

        $userTable = $this->tableName('pengguna', 'users');
        $uPk = $this->pkName($userTable, ['id_pengguna', 'id']);

        if (Schema::hasTable('pesans')) {
            $pengirimId = session('petugas_id');
            $penerima = DB::table($userTable)->where($uPk, $request->penerima_id)->first();
            $namaPenerima = $penerima->nama_lengkap ?? $penerima->name ?? $penerima->username ?? 'Penyewa';

            $data = ['created_at' => now()];
            if (Schema::hasColumn('pesans', 'pengirim_id')) $data['pengirim_id'] = $pengirimId;
            if (Schema::hasColumn('pesans', 'penerima_id')) $data['penerima_id'] = $request->penerima_id;
            if (Schema::hasColumn('pesans', 'user_id'))     $data['user_id'] = $request->penerima_id;
            if (Schema::hasColumn('pesans', 'subjek'))      $data['subjek'] = 'Chat dengan ' . $namaPenerima;
            if (Schema::hasColumn('pesans', 'nama'))        $data['nama'] = session('petugas_name', 'Petugas Kost');

            if (Schema::hasColumn('pesans', 'isi_pesan'))     $data['isi_pesan'] = $request->pesan;
            elseif (Schema::hasColumn('pesans', 'isi'))      $data['isi'] = $request->pesan;
            elseif (Schema::hasColumn('pesans', 'pesan'))    $data['pesan'] = $request->pesan;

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

        $pengumumanTable = $this->tableName('pengumuman', 'pengumumans');
        if (Schema::hasTable($pengumumanTable)) {
            $cols = Schema::getColumnListing($pengumumanTable);
            $data = [];
            if (in_array('judul', $cols, true))      $data['judul'] = $request->judul;
            if (in_array('isi', $cols, true))        $data['isi'] = $request->isi;
            if (in_array('tanggal', $cols, true))    $data['tanggal'] = now();
            if (in_array('created_at', $cols, true)) $data['created_at'] = now();

            DB::table($pengumumanTable)->insert($data);
        }

        return back()->with('success', 'Pengumuman baru berhasil dipublikasikan!');
    }

    // ==========================================
    // MASTER KOST (FASILITAS, KATEGORI KERUSAKAN & KAMAR)
    // ==========================================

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
        $kamarTable = $this->tableName('kamar', 'kamars');
        if (!Schema::hasTable($kamarTable)) {
            return $defaultKamar;
        }

        $rows = DB::table($kamarTable)->get();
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
                'id'          => $arr['id_kamar'] ?? $arr['id'] ?? ($idx + 1),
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
                'id'          => $arr['id_kamar'] ?? $arr['id'] ?? $base['id'],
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
        $userTable = $this->tableName('pengguna', 'users');
        $bookingTable = $this->tableName('booking', 'bookings');

        if (Schema::hasTable($userTable)) {
            $userCols = Schema::getColumnListing($userTable);
            if (in_array('nomor_kamar', $userCols, true)) {
                $q = DB::table($userTable)->whereNotNull('nomor_kamar');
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

        if (Schema::hasTable($bookingTable)) {
            $bookingCols = Schema::getColumnListing($bookingTable);
            $kolomKamar = in_array('nomor_kamar', $bookingCols, true)
                ? 'nomor_kamar'
                : (in_array('kamar', $bookingCols, true) ? 'kamar' : null);
            $statusCol = $this->colName($bookingTable, ['status_booking', 'status']);

            if ($kolomKamar) {
                $q = DB::table($bookingTable);
                if ($statusCol) {
                    $q->whereNotIn(DB::raw("LOWER(TRIM(COALESCE({$statusCol}, '')))"), [
                        'ditolak',
                        'rejected',
                        'batal',
                        'cancelled',
                        'selesai',
                        'expired',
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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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
        if ($redirect = $this->cekAksesAdmin()) return $redirect;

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

        $kamarTable = $this->tableName('kamar', 'kamars');
        if (Schema::hasTable($kamarTable)) {
            $cols = Schema::getColumnListing($kamarTable);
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
                    DB::table($kamarTable)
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

        if (str_contains($kategori, 'dalam kamar')) {
            return 'door-open';
        }

        if (str_contains($kategori, 'umum')) {
            return 'building-2';
        }

        return 'check-circle-2';
    }
}