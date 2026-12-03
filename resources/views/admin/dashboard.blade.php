<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Security Center — AEGIS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between">

    <div>
        <!-- TONE 1: TOP HEADER & HERO ADMIN -->
        <div class="bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 text-white pb-24">
            <nav class="border-b border-slate-800 px-6 py-3.5">
                <div class="max-w-6xl mx-auto flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="bg-white/95 px-2.5 py-1 rounded-lg">
                            <img src="{{ asset('images/aegis-transparent.png') }}" alt="AEGIS" class="h-7 w-auto object-contain">
                        </div>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-red-500/20 text-red-300 border border-red-400/30 font-semibold">
                            Administrator • Security Center
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="hidden sm:inline-block text-xs text-slate-400">{{ $admin->email }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs font-semibold px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-red-500/20 text-slate-200 hover:text-red-300 border border-slate-700 transition">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </nav>

            <div class="max-w-6xl mx-auto px-6 pt-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-indigo-400 text-xs font-bold uppercase tracking-wider">RBAC Level: Full Authority</p>
                    <h1 class="text-2xl font-bold text-white mt-1">Security & Access Control Dashboard</h1>
                    <p class="text-slate-400 text-xs mt-1">Pemantauan integritas sistem, kontrol akses akun, biometrik 2FA, dan audit log real-time.</p>
                </div>

                <!-- Status Biometrik Admin (Hanya 1x pendaftaran, terkunci permanen setelah terdaftar) -->
                <div class="bg-slate-900/90 border border-slate-700 rounded-2xl px-4 py-3 text-left sm:text-right">
                    <span class="text-[11px] text-slate-400 block">Biometrik Otorisasi Admin</span>
                    @if($admin->face_descriptor)
                        <span class="text-xs font-bold text-emerald-400 flex items-center sm:justify-end gap-1.5 mt-0.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Terkunci Permanen (Aktif)
                        </span>
                    @else
                        <button type="button" onclick="openAdminEnrollModal()"
                            class="mt-1 px-3 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold transition">
                            + Daftarkan Wajah Admin (1x)
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- TONE 2: KONTEN UTAMA -->
        <main class="max-w-6xl mx-auto px-6 -mt-14 space-y-6 pb-12">

            @if(session('success'))
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold shadow-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error') || $errors->any())
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs font-semibold shadow-sm">
                    {{ session('error') ?? $errors->first() }}
                </div>
            @endif

            <!-- 4 Kartu Statistik Keamanan -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200/90 p-5 rounded-2xl shadow-md shadow-slate-200/50">
                    <span class="text-xs font-semibold text-slate-400">Total Akun Terdaftar</span>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_users'] }}</h3>
                    <span class="text-[11px] text-indigo-600 font-medium">Admin, Dosen & Mahasiswa</span>
                </div>

                <div class="bg-white border border-slate-200/90 p-5 rounded-2xl shadow-md shadow-slate-200/50">
                    <span class="text-xs font-semibold text-slate-400">2FA Wajah Terdaftar</span>
                    <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['active_2fa'] }}</h3>
                    <span class="text-[11px] text-slate-500">128-d Vector Active</span>
                </div>

                <div class="bg-white border border-slate-200/90 p-5 rounded-2xl shadow-md shadow-slate-200/50">
                    <span class="text-xs font-semibold text-slate-400">Percobaan Ditolak / Serangan</span>
                    <h3 class="text-2xl font-bold text-red-600 mt-1">{{ $stats['failed_attempts'] }}</h3>
                    <span class="text-[11px] text-slate-500">Login Gagal / 2FA Ditolak / 403</span>
                </div>

                <div class="bg-white border border-slate-200/90 p-5 rounded-2xl shadow-md shadow-slate-200/50">
                    <span class="text-xs font-semibold text-slate-400">Akun Dinonaktifkan</span>
                    <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['blocked_users'] }}</h3>
                    <span class="text-[11px] text-slate-500">Status Akses Dibekukan</span>
                </div>
            </div>

            <!-- 1. Manajemen Pengguna & Kontrol Biometrik -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Manajemen Pengguna & Kontrol Biometrik</h2>
                        <p class="text-xs text-slate-500">Edit data mahasiswa wajib diverifikasi dengan biometrik wajah Admin.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-tambah-mhs').classList.remove('hidden')"
                        class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition">
                        + Tambah Mahasiswa
                    </button>
                    <button type="button" onclick="document.getElementById('modal-tambah-dosen').classList.remove('hidden')"
                        class="px-4 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-semibold shadow-sm transition">
                        + Tambah Dosen
                    </button>
                </div>
                

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 bg-slate-100">
                            <tr>
                                <th class="py-3 px-4 rounded-l-lg">User ID</th>
                                <th class="py-3 px-4">Email</th>
                                <th class="py-3 px-4">Peran</th>
                                <th class="py-3 px-4">UKT / Semester</th>
                                <th class="py-3 px-4">Biometrik</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 rounded-r-lg text-right">Aksi Keamanan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($users as $u)
                            @php $mhsData = $mahasiswaDetails[$u->id] ?? null; @endphp
                            <tr>
                                <td class="py-3 px-4 font-bold text-slate-800">{{ $u->username }}</td>
                                <td class="py-3 px-4 text-slate-600">{{ $u->email }}</td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full font-semibold uppercase text-[10px]
                                        {{ $u->role === 'admin' ? 'bg-red-50 text-red-600' : ($u->role === 'dosen' ? 'bg-amber-50 text-amber-700' : 'bg-indigo-50 text-indigo-600') }}">
                                        {{ $u->role }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-700 font-medium">
                                    @if($mhsData)
                                        Rp {{ number_format($mhsData['ukt_nominal'], 0, ',', '.') }}
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($u->face_descriptor)
                                        <span class="text-emerald-600 font-semibold">Terdaftar</span>
                                    @else
                                        <span class="text-slate-400">Belum Ada</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($u->is_active)
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px]">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-red-50 text-red-600 font-semibold text-[11px]">Dibekukan</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                                    @if($mhsData)
                                        <button type="button" onclick='handleEditMahasiswa(@json($mhsData))'
                                            class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 text-[11px] font-semibold">
                                            Edit (2FA)
                                        </button>
                                    @endif

                                    @if($u->id !== $admin->id)
                                        <form action="{{ route('admin.users.toggle', $u->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition
                                                {{ $u->is_active ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-emerald-200 text-emerald-600 hover:bg-emerald-50' }}">
                                                {{ $u->is_active ? 'Bekukan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        @if($u->face_descriptor)
                                        <form action="{{ route('admin.users.reset-face', $u->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-[11px] font-semibold">
                                                Reset Wajah
                                            </button>
                                        </form>
                                        @endif
                                    @else
                                        <span class="text-[11px] text-slate-400 italic">Sesi Aktif</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. Verifikasi Pembayaran SPP Mahasiswa -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-3">Verifikasi Tagihan SPP Mahasiswa</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 bg-slate-100">
                            <tr>
                                <th class="py-2.5 px-4 rounded-l-lg">NIM</th>
                                <th class="py-2.5 px-4">Semester</th>
                                <th class="py-2.5 px-4">Nomor VA</th>
                                <th class="py-2.5 px-4">Nominal</th>
                                <th class="py-2.5 px-4">Status</th>
                                <th class="py-2.5 px-4 rounded-r-lg text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($sppList as $spp)
                            <tr>
                                <td class="py-2.5 px-4 font-bold text-slate-800">{{ $spp->username }}</td>
                                <td class="py-2.5 px-4">Semester {{ $spp->semester }}</td>
                                <td class="py-2.5 px-4 font-mono text-indigo-600 font-semibold">{{ $spp->va_number }}</td>
                                <td class="py-2.5 px-4">Rp {{ number_format($spp->amount, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full font-semibold text-[11px] {{ $spp->status === 'LUNAS' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $spp->status }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 text-right">
                                    @if($spp->status !== 'LUNAS')
                                    <form action="{{ route('admin.spp.approve', $spp->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold">
                                            Verifikasi Lunas
                                        </button>
                                    </form>
                                    @else
                                        <span class="text-[11px] text-slate-400">Terverifikasi</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">Belum ada tagihan SPP yang masuk.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Global Security Audit Trail -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-3">Global Security Audit Trail</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 bg-slate-100">
                            <tr>
                                <th class="py-2.5 px-3 rounded-l-lg">Waktu</th>
                                <th class="py-2.5 px-3">Aktor</th>
                                <th class="py-2.5 px-3">Peristiwa Keamanan</th>
                                <th class="py-2.5 px-3">Tabel Target</th>
                                <th class="py-2.5 px-3 rounded-r-lg">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($logs as $log)
                            <tr>
                                <td class="py-2.5 px-3 text-slate-500">{{ $log->created_at }}</td>
                                <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $log->username ?? 'Guest / Unknown' }}</td>
                                <td class="py-2.5 px-3 font-mono font-semibold {{ str_contains($log->action, 'FAILED') || str_contains($log->action, 'REJECTED') || str_contains($log->action, 'UNAUTHORIZED') ? 'text-red-600' : 'text-indigo-600' }}">
                                    {{ $log->action }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-500">{{ $log->target_table }}</td>
                                <td class="py-2.5 px-3 text-slate-500">{{ $log->ip_address }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <footer class="py-3.5 text-center text-xs text-slate-500 border-t border-slate-200 bg-white">
        &copy; {{ date('Y') }} AEGIS — Politeknik Negeri Medan. Security Command Center.
    </footer>

    <!-- MODAL 1: TAMBAH MAHASISWA BARU (TERMASUK INPUT UKT) -->
    <div id="modal-tambah-mhs" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-slate-200 my-8">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tambah Mahasiswa Baru</h3>
                    <p class="text-xs text-slate-500">Data sensitif otomatis dienkripsi AES-256-CBC.</p>
                </div>
                <button type="button" onclick="document.getElementById('modal-tambah-mhs').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>

            <form action="{{ route('admin.mahasiswa.store') }}" method="POST" class="mt-4 space-y-3 text-xs">
                @csrf
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIM (User ID)</label>
                        <input type="text" name="nim" required placeholder="2405102099" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" required placeholder="Nama Mahasiswa" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email Institusi</label>
                        <input type="email" name="email" required placeholder="nama@students.polmed.ac.id" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Password Awal (Min. 8)</label>
                        <input type="password" name="password" required placeholder="MhsAegis#2026" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Program Studi</label>
                        <input type="text" name="prodi" value="D3 Manajemen Informatika" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Semester</label>
                        <select name="semester" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            @for($i = 1; $i <= 8; $i++)
                                <option value="{{ $i }}" {{ $i === 5 ? 'selected' : '' }}>Semester {{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nominal UKT (Rp)</label>
                        <input type="number" name="ukt_nominal" value="3500000" min="500000" step="50000" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block mb-2">Data Sensitif (Terenkripsi AES-256)</span>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">NIK (16 Digit)</label>
                            <input type="text" name="nik" maxlength="16" minlength="16" required placeholder="1271011410060002" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">No. Handphone</label>
                            <input type="text" name="no_hp" required placeholder="081234567899" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                    </div>
                    <div class="mt-2.5">
                        <label class="block font-semibold text-slate-700 mb-1">Alamat Domisili</label>
                        <textarea name="alamat" rows="2" required placeholder="Jl. Almamater No. 1, Medan" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                    </div>
                </div>

                <div class="flex gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('modal-tambah-mhs').classList.add('hidden')" class="flex-1 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold shadow-md">Simpan & Enkripsi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: PENDAFTARAN WAJAH ADMIN (1X SEUMUR HIDUP) -->
    <div id="modal-admin-enroll" class="hidden fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl">
            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold">Registrasi Permanen 1x</span>
            <h3 class="text-base font-bold text-slate-900 mt-2">Daftarkan Biometrik Admin</h3>
            <p class="text-xs text-slate-500 mt-1 mb-4">Setelah disimpan, wajah Admin dikunci permanen dan tidak dapat dibuat ulang.</p>
            <div class="w-60 h-44 mx-auto rounded-2xl overflow-hidden bg-slate-900 border-2 border-amber-500 mb-4">
                <video id="admin-enroll-video" autoplay muted playsinline class="w-full h-full object-cover transform scale-x-[-1]"></video>
            </div>
            <p id="admin-enroll-status" class="text-xs font-medium text-indigo-600 mb-4">Menyiapkan kamera...</p>
            <div class="flex gap-2">
                <button type="button" onclick="closeAdminCameras()" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Tutup</button>
                <button type="button" id="btn-save-admin-face" disabled class="flex-1 py-2.5 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold disabled:opacity-50">Kunci Wajah Admin</button>
            </div>
        </div>
    </div>

    <!-- MODAL 3: STEP-UP VERIFIKASI WAJAH ADMIN SEBELUM EDIT MAHASISWA -->
    <div id="modal-admin-verify" class="hidden fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl">
            <span class="px-2.5 py-1 rounded-full bg-red-50 text-red-600 text-[11px] font-bold">Step-Up Security Check</span>
            <h3 class="text-base font-bold text-slate-900 mt-2">Verifikasi Wajah Admin</h3>
            <p class="text-xs text-slate-500 mt-1 mb-4">Pindai wajah Admin untuk membuka akses pengubahan data mahasiswa.</p>
            <div class="w-60 h-44 mx-auto rounded-2xl overflow-hidden bg-slate-900 border-2 border-indigo-500 mb-4">
                <video id="admin-verify-video" autoplay muted playsinline class="w-full h-full object-cover transform scale-x-[-1]"></video>
            </div>
            <p id="admin-verify-status" class="text-xs font-medium text-indigo-600 mb-4 animate-pulse">Memindai wajah Admin...</p>
            <button type="button" onclick="closeAdminCameras()" class="w-full py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
        </div>
    </div>

    <!-- MODAL 4: FORM EDIT DATA MAHASISWA (TERBUKA HANYA SETELAH LOLOS WAJAH ADMIN) -->
    <div id="modal-edit-mhs" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-slate-200 my-8">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="text-[10px] font-bold text-emerald-600 uppercase">Otorisasi Biometrik Admin Terverifikasi</span>
                    <h3 class="text-base font-bold text-slate-900">Edit Data Mahasiswa</h3>
                </div>
                <button type="button" onclick="document.getElementById('modal-edit-mhs').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>

            <form id="form-edit-mhs" method="POST" class="mt-4 space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIM (Read-Only)</label>
                        <input type="text" id="edit-nim" disabled class="w-full px-3.5 py-2 bg-slate-100 border border-slate-200 rounded-xl text-slate-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" id="edit-nama" name="nama_lengkap" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email Institusi</label>
                        <input type="email" id="edit-email" name="email" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nominal UKT (Rp)</label>
                        <input type="number" id="edit-ukt" name="ukt_nominal" min="500000" step="50000" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Program Studi</label>
                        <input type="text" id="edit-prodi" name="prodi" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Semester</label>
                        <select id="edit-semester" name="semester" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            @for($i = 1; $i <= 8; $i++)
                                <option value="{{ $i }}">Semester {{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block mb-2">Data Sensitif (Dienkripsi Ulang AES-256)</span>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">NIK (16 Digit)</label>
                            <input type="text" id="edit-nik" name="nik" maxlength="16" minlength="16" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">No. Handphone</label>
                            <input type="text" id="edit-hp" name="no_hp" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                    </div>
                    <div class="mt-2.5">
                        <label class="block font-semibold text-slate-700 mb-1">Alamat Domisili</label>
                        <textarea id="edit-alamat" name="alamat" rows="2" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                    </div>
                </div>

                <div class="flex gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('modal-edit-mhs').classList.add('hidden')" class="flex-1 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-md">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>


    <!-- MODAL TAMBAH DOSEN BARU -->
<div id="modal-tambah-dosen" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900">Tambah Akun Dosen</h3>
                <p class="text-xs text-slate-500">Kata sandi otomatis di-hash menggunakan Bcrypt Laravel.</p>
            </div>
            <button type="button" onclick="document.getElementById('modal-tambah-dosen').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
        </div>

        <form action="{{ route('admin.dosen.store') }}" method="POST" class="mt-4 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">NIP / User ID Dosen</label>
                <input type="text" name="nip" required placeholder="198501012010121002"
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email Institusi</label>
                <input type="email" name="email" required placeholder="dosen@polmed.ac.id"
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Password Awal (Min. 8 Karakter)</label>
                <input type="password" name="password" required placeholder="DosenAegis#2026"
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
            </div>

            <div class="flex gap-2 pt-3">
                <button type="button" onclick="document.getElementById('modal-tambah-dosen').classList.add('hidden')"
                    class="flex-1 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                    class="flex-1 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold shadow-md">
                    Simpan Akun Dosen
                </button>
            </div>
        </form>
    </div>
</div>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const adminDescriptorRaw = @json($admin->face_descriptor ? json_decode($admin->face_descriptor) : null);
        let activeStream = null;
        let verifyTimer = null;

        async function loadFaceModels() {
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
                faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
                faceapi.nets.faceRecognitionNet.loadFromUri('/models')
            ]);
        }

        function closeAdminCameras() {
            if (verifyTimer) clearInterval(verifyTimer);
            if (activeStream) activeStream.getTracks().forEach(t => t.stop());
            document.getElementById('modal-admin-enroll').classList.add('hidden');
            document.getElementById('modal-admin-verify').classList.add('hidden');
        }

        // 1. Pendaftaran Wajah Admin (1x seumur hidup)
        async function openAdminEnrollModal() {
            document.getElementById('modal-admin-enroll').classList.remove('hidden');
            const status = document.getElementById('admin-enroll-status');
            const btn = document.getElementById('btn-save-admin-face');
            const video = document.getElementById('admin-enroll-video');

            status.textContent = 'Memuat model biometrik...';
            await loadFaceModels();

            activeStream = await navigator.mediaDevices.getUserMedia({ video: { width: 320, height: 240 } });
            video.srcObject = activeStream;
            status.textContent = 'Kamera siap. Klik "Kunci Wajah Admin".';
            btn.disabled = false;

            btn.onclick = async () => {
                btn.disabled = true;
                status.textContent = 'Mengekstrak 128-d vektor wajah...';
                const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
                if (!detection) {
                    status.textContent = 'Wajah tidak terdeteksi! Coba lagi.';
                    btn.disabled = false;
                    return;
                }

                const res = await fetch("{{ route('admin.enroll-face') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ descriptor: Array.from(detection.descriptor) })
                });

                const data = await res.json();
                alert(data.message);
                closeAdminCameras();
                location.reload();
            };
        }

        // 2. Klik Tombol Edit Mahasiswa -> Cek apakah Admin sudah punya wajah atau wajib verifikasi
        async function handleEditMahasiswa(mhsData) {
            if (!adminDescriptorRaw) {
                alert('Anda belum memiliki data biometrik wajah! Silakan daftarkan wajah Admin terlebih dahulu (hanya 1x) sebelum mengedit data mahasiswa.');
                openAdminEnrollModal();
                return;
            }

            // Buka modal verifikasi wajah Admin
            document.getElementById('modal-admin-verify').classList.remove('hidden');
            const status = document.getElementById('admin-verify-status');
            const video = document.getElementById('admin-verify-video');
            const stored = new Float32Array(adminDescriptorRaw);

            status.textContent = 'Menyiapkan kamera verifikasi...';
            await loadFaceModels();

            activeStream = await navigator.mediaDevices.getUserMedia({ video: { width: 320, height: 240 } });
            video.srcObject = activeStream;

            const options = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.6 });
            let attempts = 0;
            let done = false;

            video.onplay = () => {
                status.textContent = 'Memindai wajah Admin...';
                verifyTimer = setInterval(async () => {
                    if (done) return;
                    const detection = await faceapi.detectSingleFace(video, options).withFaceLandmarks().withFaceDescriptor();

                    if (detection && !done) {
                        const dist = faceapi.euclideanDistance(detection.descriptor, stored);
                        if (dist < 0.43) {
                            done = true;
                            closeAdminCameras();
                            openEditMahasiswaForm(mhsData);
                        } else {
                            attempts++;
                            status.textContent = `Wajah tidak cocok (${attempts}/8)...`;
                            if (attempts >= 8) {
                                done = true;
                                closeAdminCameras();
                                alert('Akses Ditolak: Wajah tidak cocok dengan biometrik Admin!');
                            }
                        }
                    }
                }, 450);
            };
        }

        function openEditMahasiswaForm(mhs) {
            document.getElementById('form-edit-mhs').action = `/admin/mahasiswa/${mhs.user_id}`;
            document.getElementById('edit-nim').value = mhs.nim;
            document.getElementById('edit-nama').value = mhs.nama_lengkap;
            document.getElementById('edit-email').value = mhs.email;
            document.getElementById('edit-ukt').value = mhs.ukt_nominal;
            document.getElementById('edit-prodi').value = mhs.prodi;
            document.getElementById('edit-semester').value = mhs.semester;
            document.getElementById('edit-nik').value = mhs.nik;
            document.getElementById('edit-hp').value = mhs.no_hp;
            document.getElementById('edit-alamat').value = mhs.alamat;
            document.getElementById('modal-edit-mhs').classList.remove('hidden');
        }
    </script>
</body>
</html>