<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AegisController extends Controller
{
    private function getRedirectByRole(User $user): string
    {
        return match ($user->role) {
            'admin' => '/admin/dashboard',
            'dosen' => '/dosen/dashboard',
            default => '/dashboard',
        };
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect($this->getRedirectByRole(Auth::user()));
        }
        return view('auth.login');
    }

    // TAHAP 1: Validasi Kredensial (AJAX JSON)
    public function verifyCredentials(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        Auth::logout();
        $request->session()->forget('pending_2fa_user_id');

        $user = User::where('username', $request->username)->where('is_active', true)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            DB::table('audit_logs')->insert([
                'user_id' => $user?->id,
                'action' => 'LOGIN_FAILED (' . $request->username . ')',
                'target_table' => 'users',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'NIM/NIP tidak valid, kata sandi salah, atau akun sedang dibekukan.'
            ], 401);
        }

        if (empty($user->face_descriptor)) {
            Auth::login($user);
            $request->session()->regenerate();

            DB::table('audit_logs')->insert([
                'user_id' => $user->id,
                'action' => 'LOGIN_SUCCESS (NO_2FA_YET)',
                'target_table' => 'users',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'status' => 'authenticated',
                'redirect' => $this->getRedirectByRole($user)
            ]);
        }

        $request->session()->put('pending_2fa_user_id', $user->id);

        return response()->json([
            'status' => 'require_2fa',
            'nama' => $user->profile?->nama_lengkap ?? $user->username,
            'descriptor' => json_decode($user->face_descriptor)
        ]);
    }

    // TAHAP 2: Finalisasi Login Setelah Wajah Cocok
    public function complete2fa(Request $request)
    {
        $userId = $request->session()->get('pending_2fa_user_id');

        if (!$userId) {
            return response()->json(['status' => 'error', 'message' => 'Sesi 2FA kadaluarsa.'], 403);
        }

        $user = User::findOrFail($userId);
        $request->session()->forget('pending_2fa_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        DB::table('audit_logs')->insert([
            'user_id' => $user->id,
            'action' => 'LOGIN_2FA_VERIFIED',
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => 'authenticated',
            'redirect' => $this->getRedirectByRole($user)
        ]);
    }

    public function log2faFailed(Request $request)
    {
        $userId = $request->session()->get('pending_2fa_user_id');
        $request->session()->forget('pending_2fa_user_id');

        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'action' => '2FA_FACE_REJECTED',
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'rejected']);
    }

    // ================= PANEL MAHASISWA =================
    public function dashboard()
    {
        $user = Auth::user();
        $profile = $user->profile;
        $logs = DB::table('audit_logs')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('dashboard', compact('user', 'profile', 'logs'));
    }

    public function enrollFace(Request $request)
    {
        $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->update([
            'face_descriptor' => json_encode($request->descriptor),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => $user->id,
            'action' => 'BIOMETRIC_FACE_ENROLLED',
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Struktur biometrik wajah berhasil didaftarkan!'
        ]);
    }

    public function profil()
    {
        $user = Auth::user();
        $profile = $user->profile;
        return view('student.profil', compact('user', 'profile'));
    }

    public function showUpdatePassword()
    {
        $user = Auth::user();
        return view('student.update-password', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => $user->id,
            'action' => 'PASSWORD_UPDATED',
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Password berhasil diperbarui dan dienkripsi ulang dengan Bcrypt!');
    }

    public function daftarMataKuliah()
    {
        $user = Auth::user();
        $matkul = DB::table('mata_kuliah')->orderBy('semester')->get();
        return view('student.mata-kuliah', compact('user', 'matkul'));
    }

    public function nilaiMataKuliah()
    {
        $user = Auth::user();
        $profile = $user->profile;

        $columns = Schema::getColumnListing('krs');
        $fkColumn = in_array('mahasiswa_id', $columns) ? 'mahasiswa_id'
            : (in_array('mahasiswa_profile_id', $columns) ? 'mahasiswa_profile_id' : 'user_id');

        $ownerId = ($fkColumn === 'user_id') ? $user->id : ($profile?->id ?? 0);

        $krs = DB::table('krs')
            ->join('mata_kuliah', 'krs.mata_kuliah_id', '=', 'mata_kuliah.id')
            ->where('krs.' . $fkColumn, $ownerId)
            ->select(
                'mata_kuliah.kode_mk',
                'mata_kuliah.nama_mk',
                'mata_kuliah.sks',
                'mata_kuliah.semester',
                'krs.nilai_huruf',
                'krs.integrity_hash'
            )
            ->get();

        return view('student.nilai-mata-kuliah', compact('user', 'krs'));
    }

    public function pembayaranSpp()
    {
        $user = Auth::user();
        $profile = $user->profile;
        $uktNominal = $profile->ukt_nominal ?? 3500000;

        $payments = DB::table('spp_payments')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        return view('student.pembayaran-spp', compact('user', 'payments', 'uktNominal'));
    }

    public function tambahTagihanSpp(Request $request)
    {
        $request->validate([
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $user = Auth::user();
        $profile = $user->profile;

        $exists = DB::table('spp_payments')
            ->where('user_id', $user->id)
            ->where('semester', $request->semester)
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tagihan SPP untuk Semester ' . $request->semester . ' sudah terdaftar dalam riwayat.'
            ], 422);
        }

        $vaNumber = '88901' . $user->username . '0' . $request->semester;
        $amount = $profile->ukt_nominal ?? 3500000;

        DB::table('spp_payments')->insert([
            'user_id' => $user->id,
            'semester' => $request->semester,
            'va_number' => $vaNumber,
            'amount' => $amount,
            'status' => 'BELUM LUNAS',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => $user->id,
            'action' => 'SPP_BILL_CREATED (SEMESTER ' . $request->semester . ')',
            'target_table' => 'spp_payments',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'va_number' => $vaNumber,
            'semester' => $request->semester,
            'amount' => number_format($amount, 0, ',', '.')
        ]);
    }

    // ================= PANEL DOSEN (INPUT NILAI + SHA-256) =================
    public function dosenDashboard()
    {
        $dosen = Auth::user();
        $matkulList = DB::table('mata_kuliah')->orderBy('semester')->get();
        $mahasiswaList = DB::table('mahasiswa_profiles')
            ->join('users', 'mahasiswa_profiles.user_id', '=', 'users.id')
            ->select('mahasiswa_profiles.id as profile_id', 'users.id as user_id', 'users.username as nim', 'mahasiswa_profiles.nama_lengkap', 'mahasiswa_profiles.prodi')
            ->orderBy('users.username')
            ->get();

        $columns = Schema::getColumnListing('krs');
        $fkColumn = in_array('mahasiswa_id', $columns) ? 'mahasiswa_id'
            : (in_array('mahasiswa_profile_id', $columns) ? 'mahasiswa_profile_id' : 'user_id');

        $joinTarget = ($fkColumn === 'user_id') ? 'users.id' : 'mahasiswa_profiles.id';

        $nilaiList = DB::table('krs')
            ->join('mata_kuliah', 'krs.mata_kuliah_id', '=', 'mata_kuliah.id')
            ->join('mahasiswa_profiles', 'krs.' . $fkColumn, '=', $joinTarget)
            ->join('users', 'mahasiswa_profiles.user_id', '=', 'users.id')
            ->select(
                'krs.id',
                'users.username as nim',
                'mahasiswa_profiles.nama_lengkap',
                'mata_kuliah.kode_mk',
                'mata_kuliah.nama_mk',
                'mata_kuliah.sks',
                'krs.nilai_angka',
                'krs.nilai_huruf',
                'krs.integrity_hash'
            )
            ->orderByDesc('krs.id')
            ->get();

        return view('dosen.dashboard', compact('dosen', 'matkulList', 'mahasiswaList', 'nilaiList'));
    }

    // Tambah Mata Kuliah Baru oleh Dosen (RBAC Dosen + Audit Log)
    public function storeMataKuliahDosen(Request $request)
    {
        $request->validate([
            'kode_mk' => ['required', 'string', 'max:20', 'unique:mata_kuliah,kode_mk'],
            'nama_mk' => ['required', 'string', 'max:100'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        $data = [
            'kode_mk' => strtoupper(trim($request->kode_mk)),
            'nama_mk' => trim($request->nama_mk),
            'sks' => $request->sks,
            'semester' => $request->semester,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Simpan relasi dosen pengampu jika kolom dosen_id tersedia
        if (Schema::hasColumn('mata_kuliah', 'dosen_id')) {
            $data['dosen_id'] = Auth::id();
        }

        DB::table('mata_kuliah')->insert($data);

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => 'DOSEN_CREATED_MATKUL: ' . strtoupper($request->kode_mk) . ' - ' . $request->nama_mk,
            'target_table' => 'mata_kuliah',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Mata kuliah ' . $request->nama_mk . ' berhasil ditambahkan dan langsung tersedia untuk mahasiswa!');
    }

    public function storeNilaiDosen(Request $request)
    {
        $request->validate([
            'mahasiswa_profile_id' => ['required', 'integer'],
            'mata_kuliah_id' => ['required', 'integer'],
            'nilai_angka' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $angka = (float) $request->nilai_angka;
        $huruf = match (true) {
            $angka >= 85 => 'A',
            $angka >= 75 => 'B',
            $angka >= 60 => 'C',
            $angka >= 50 => 'D',
            default => 'E',
        };

        $profile = DB::table('mahasiswa_profiles')->where('id', $request->mahasiswa_profile_id)->first();
        $columns = Schema::getColumnListing('krs');
        $fkColumn = in_array('mahasiswa_id', $columns) ? 'mahasiswa_id'
            : (in_array('mahasiswa_profile_id', $columns) ? 'mahasiswa_profile_id' : 'user_id');

        $ownerId = ($fkColumn === 'user_id') ? $profile->user_id : $profile->id;

        // Buat SHA-256 Integrity Checksum untuk mencegah manipulasi nilai di database
        $rawPayload = $ownerId . '|' . $request->mata_kuliah_id . '|' . $angka . '|' . $huruf . '|' . config('app.key');
        $integrityHash = hash('sha256', $rawPayload);

        $existing = DB::table('krs')
            ->where($fkColumn, $ownerId)
            ->where('mata_kuliah_id', $request->mata_kuliah_id)
            ->first();

        $dataToSave = [
            $fkColumn => $ownerId,
            'mata_kuliah_id' => $request->mata_kuliah_id,
            'nilai_angka' => $angka,
            'nilai_huruf' => $huruf,
            'integrity_hash' => $integrityHash,
            'updated_at' => now(),
        ];

        if (in_array('tahun_akademik', $columns)) {
            $dataToSave['tahun_akademik'] = '2026/2027';
        }
        if (in_array('status', $columns)) {
            $dataToSave['status'] = 'Disetujui';
        }

        if ($existing) {
            DB::table('krs')->where('id', $existing->id)->update($dataToSave);
        } else {
            $dataToSave['created_at'] = now();
            DB::table('krs')->insert($dataToSave);
        }

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => 'DOSEN_INPUT_NILAI (MK_ID:' . $request->mata_kuliah_id . ' -> ' . $huruf . ')',
            'target_table' => 'krs',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Nilai berhasil disimpan dengan tanda tangan integritas SHA-256!');
    }

    // ================= PANEL ADMIN (SECURITY & RBAC) =================
    public function adminDashboard()
    {
        $admin = Auth::user();
        $users = User::orderBy('id')->get();
        $profiles = DB::table('mahasiswa_profiles')->get()->keyBy('user_id');

        $mahasiswaDetails = [];
        foreach ($users->where('role', 'mahasiswa') as $mhs) {
            $p = $profiles->get($mhs->id);
            $mahasiswaDetails[$mhs->id] = [
                'user_id' => $mhs->id,
                'nim' => $mhs->username,
                'email' => $mhs->email,
                'nama_lengkap' => $p->nama_lengkap ?? '',
                'prodi' => $p->prodi ?? 'D3 Manajemen Informatika',
                'semester' => $p->semester ?? 5,
                'ukt_nominal' => $p->ukt_nominal ?? 3500000,
                'nik' => $p && $p->nik_encrypted ? Crypt::decryptString($p->nik_encrypted) : '',
                'no_hp' => $p && $p->no_hp_encrypted ? Crypt::decryptString($p->no_hp_encrypted) : '',
                'alamat' => $p && $p->alamat_encrypted ? Crypt::decryptString($p->alamat_encrypted) : '',
            ];
        }

        $logs = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.username', 'users.role')
            ->orderByDesc('audit_logs.created_at')
            ->limit(15)
            ->get();

        $sppList = DB::table('spp_payments')
            ->join('users', 'spp_payments.user_id', '=', 'users.id')
            ->select('spp_payments.*', 'users.username')
            ->orderByDesc('spp_payments.created_at')
            ->get();

        $stats = [
            'total_users' => $users->count(),
            'active_2fa' => $users->whereNotNull('face_descriptor')->count(),
            'failed_attempts' => DB::table('audit_logs')
                ->where('action', 'like', '%FAILED%')
                ->orWhere('action', 'like', '%REJECTED%')
                ->orWhere('action', 'like', '%UNAUTHORIZED%')
                ->count(),
            'blocked_users' => $users->where('is_active', false)->count(),
        ];

        return view('admin.dashboard', compact('admin', 'users', 'mahasiswaDetails', 'logs', 'sppList', 'stats'));
    }

    // Pendaftaran Wajah Admin (Hanya 1x, tidak bisa sembarangan dibuat ulang)
    public function enrollAdminFace(Request $request)
    {
        $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
        ]);

        /** @var \App\Models\User $admin */
        $admin = Auth::user();

        if (!empty($admin->face_descriptor)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Biometrik Admin sudah terkunci permanen dan tidak dapat didaftarkan ulang.'
            ], 403);
        }

        $admin->update([
            'face_descriptor' => json_encode($request->descriptor),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => $admin->id,
            'action' => 'ADMIN_BIOMETRIC_ENROLLED_PERMANENT',
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Biometrik Admin berhasil didaftarkan dan dikunci permanen!'
        ]);
    }

    // Tambah Mahasiswa Baru (Termasuk Nominal UKT & Enkripsi AES-256)
    public function storeMahasiswa(Request $request)
    {
        $request->validate([
            'nim' => ['required', 'string', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'nama_lengkap' => ['required', 'string'],
            'prodi' => ['required', 'string'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
            'ukt_nominal' => ['required', 'numeric', 'min:500000'],
            'nik' => ['required', 'string', 'size:16'],
            'no_hp' => ['required', 'string'],
            'alamat' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($request) {
            $newUser = User::create([
                'username' => $request->nim,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);

            DB::table('mahasiswa_profiles')->insert([
                'user_id' => $newUser->id,
                'nama_lengkap' => $request->nama_lengkap,
                'prodi' => $request->prodi,
                'semester' => $request->semester,
                'ukt_nominal' => $request->ukt_nominal,
                'nik_encrypted' => Crypt::encryptString($request->nik),
                'no_hp_encrypted' => Crypt::encryptString($request->no_hp),
                'alamat_encrypted' => Crypt::encryptString($request->alamat),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => Auth::id(),
                'action' => 'ADMIN_CREATED_MAHASISWA: ' . $request->nim,
                'target_table' => 'mahasiswa_profiles',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Mahasiswa baru (' . $request->nama_lengkap . ') berhasil ditambahkan dengan enkripsi AES-256!');
    }

    // Tambah Akun Dosen Baru (Otomatis Hash Bcrypt $2y$)
    public function storeDosen(Request $request)
    {
        $request->validate([
            'nip' => ['required', 'string', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'username' => $request->nip,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'dosen',
            'is_active' => true,
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => 'ADMIN_CREATED_DOSEN: ' . $request->nip,
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Akun Dosen (' . $request->nip . ') berhasil ditambahkan dengan hashing Bcrypt!');
    }

    // Update Data Mahasiswa (Setelah Lolos Step-Up Face Verification Admin)
    public function updateMahasiswa(Request $request, $userId)
    {
        $request->validate([
            'nama_lengkap' => ['required', 'string'],
            'email' => ['required', 'email'],
            'prodi' => ['required', 'string'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
            'ukt_nominal' => ['required', 'numeric', 'min:500000'],
            'nik' => ['required', 'string', 'size:16'],
            'no_hp' => ['required', 'string'],
            'alamat' => ['required', 'string'],
        ]);

        $targetUser = User::where('id', $userId)->where('role', 'mahasiswa')->firstOrFail();

        DB::transaction(function () use ($request, $targetUser) {
            $targetUser->update(['email' => $request->email]);

            DB::table('mahasiswa_profiles')->where('user_id', $targetUser->id)->update([
                'nama_lengkap' => $request->nama_lengkap,
                'prodi' => $request->prodi,
                'semester' => $request->semester,
                'ukt_nominal' => $request->ukt_nominal,
                'nik_encrypted' => Crypt::encryptString($request->nik),
                'no_hp_encrypted' => Crypt::encryptString($request->no_hp),
                'alamat_encrypted' => Crypt::encryptString($request->alamat),
                'updated_at' => now(),
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => Auth::id(),
                'action' => 'ADMIN_EDITED_MAHASISWA_2FA_VERIFIED: ' . $targetUser->username,
                'target_table' => 'mahasiswa_profiles',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Data mahasiswa (' . $request->nama_lengkap . ') berhasil diperbarui setelah verifikasi biometrik Admin!');
    }

    public function toggleUserStatus(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ($target->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Admin Anda sendiri.');
        }

        $target->update(['is_active' => !$target->is_active]);

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => ($target->is_active ? 'ADMIN_ACTIVATED_USER: ' : 'ADMIN_SUSPENDED_USER: ') . $target->username,
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status akun ' . $target->username . ' berhasil diperbarui.');
    }

    // Reset Data Biometrik Mahasiswa/Dosen (Admin TIDAK bisa reset wajahnya sendiri)
    public function resetUserFace(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ($target->role === 'admin') {
            return back()->with('error', 'Data biometrik Admin tidak dapat direset.');
        }

        $target->update(['face_descriptor' => null]);

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => 'ADMIN_RESET_BIOMETRIC: ' . $target->username,
            'target_table' => 'users',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Data wajah 2FA untuk ' . $target->username . ' berhasil direset.');
    }

    public function approveSpp(Request $request, $id)
    {
        DB::table('spp_payments')->where('id', $id)->update([
            'status' => 'LUNAS',
            'updated_at' => now(),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => 'ADMIN_VERIFIED_SPP_ID_' . $id,
            'target_table' => 'spp_payments',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status pembayaran SPP berhasil diverifikasi LUNAS.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}