<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Dosen — AEGIS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between">

    <div>
        <!-- HEADER 2-TONE DOSEN -->
        <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-indigo-950 text-white pb-20">
            <nav class="border-b border-slate-800 px-6 py-3.5">
                <div class="max-w-6xl mx-auto flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class=" px-2.5 py-1 rounded-lg">
                            <img src="{{ asset('images/aegis-panjang.png') }}" alt="AEGIS" class="h-7 w-auto invert object-contain">
                        </div>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 font-semibold">
                            Portal Dosen Pengampu
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="hidden sm:inline-block text-xs text-slate-300">NIP: {{ $dosen->username }}</span>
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
                    <p class="text-indigo-300 text-xs font-semibold uppercase tracking-wider">Tahun Akademik 2026/2027 • Manajemen Informatika</p>
                    <h1 class="text-2xl font-bold text-white mt-1">Dashboard Penilaian Akademik Dosen</h1>
                    <p class="text-slate-300 text-xs mt-1">Setiap nilai yang diinput otomatis ditandatangani dengan hash.</p>
                </div>
                <div class="bg-slate-800/80 border border-slate-700 rounded-2xl px-4 py-3 text-left sm:text-right">
                    <span class="text-[11px] text-slate-400 block">Proteksi Integritas Nilai</span>
                    <span class="text-xs font-bold text-emerald-400 flex items-center sm:justify-end gap-1.5 mt-0.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Checksum Active
                    </span>
                </div>
            </div>
        </div>

        <!-- KONTEN UTAMA DOSEN -->
        <main class="max-w-6xl mx-auto px-6 -mt-12 space-y-6 pb-12">

            @if(session('success'))
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold shadow-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs font-semibold shadow-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- 1. GRID 2 KOLOM: TAMBAH MATA KULIAH & INPUT NILAI -->
            <div class="grid lg:grid-cols-12 gap-6">
                
                <!-- Panel Kiri (5 Kolom): Tambah Mata Kuliah Baru -->
                <div class="lg:col-span-5 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-md shadow-slate-200/50">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold uppercase">Kurikulum</span>
                        <h2 class="text-base font-bold text-slate-900">Tambah Mata Kuliah</h2>
                    </div>
                    <p class="text-xs text-slate-500 mb-4">Mata kuliah baru otomatis tampil pada daftar mata kuliah mahasiswa.</p>

                    <form action="{{ route('dosen.matkul.store') }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Kode MK</label>
                                <input type="text" name="kode_mk" required placeholder="MI501"
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl uppercase focus:bg-white focus:outline-none focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">SKS</label>
                                <select name="sks" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
                                    <option value="2">2 SKS</option>
                                    <option value="3" selected>3 SKS</option>
                                    <option value="4">4 SKS</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Mata Kuliah</label>
                            <input type="text" name="nama_mk" required placeholder="Contoh: Keamanan Sistem Informasi"
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Semester</label>
                            <select name="semester" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
                                @for($i = 1; $i <= 8; $i++)
                                    <option value="{{ $i }}" {{ $i === 5 ? 'selected' : '' }}>Semester {{ $i }}</option>
                                @endfor
                            </select>
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold rounded-xl shadow-sm transition mt-1">
                            + Tambah Mata Kuliah
                        </button>
                    </form>
                </div>

                <!-- Panel Kanan (7 Kolom): Input Nilai Mata Kuliah Mahasiswa -->
                <div class="lg:col-span-7 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-md shadow-slate-200/50 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold Signed</span>
                            <h2 class="text-base font-bold text-slate-900">Input Nilai Mata Kuliah Mahasiswa</h2>
                        </div>
                        <p class="text-xs text-slate-500 mb-4">Pilih mahasiswa dan mata kuliah, lalu masukkan nilai angka (0–100).</p>

                        <form action="{{ route('dosen.nilai.store') }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Mahasiswa</label>
                                <select name="mahasiswa_profile_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
                                    <option value="">-- Pilih Mahasiswa --</option>
                                    @foreach($mahasiswaList as $mhs)
                                        <option value="{{ $mhs->profile_id }}">{{ $mhs->nim }} — {{ $mhs->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold text-slate-700 mb-1">Mata Kuliah</label>
                                    <select name="mata_kuliah_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
                                        <option value="">-- Pilih Mata Kuliah --</option>
                                        @foreach($matkulList as $mk)
                                            <option value="{{ $mk->id }}">{{ $mk->kode_mk }} — {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Nilai Angka</label>
                                    <input type="number" name="nilai_angka" min="0" max="100" step="0.01" required placeholder="88.5"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <button type="submit" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl shadow-md shadow-indigo-200 transition">
                                Simpan Nilai
                            </button>
                        </form>
                    </div>
                </div>

            </div>

            <!-- 2. Daftar Mata Kuliah Terdaftar -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Mata Kuliah Aktif</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 bg-slate-100">
                            <tr>
                                <th class="py-2.5 px-4 rounded-l-lg">Kode MK</th>
                                <th class="py-2.5 px-4">Nama Mata Kuliah</th>
                                <th class="py-2.5 px-4">SKS</th>
                                <th class="py-2.5 px-4 rounded-r-lg">Semester</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($matkulList as $mk)
                            <tr>
                                <td class="py-2.5 px-4 font-bold text-indigo-600">{{ $mk->kode_mk }}</td>
                                <td class="py-2.5 px-4 font-medium text-slate-800">{{ $mk->nama_mk }}</td>
                                <td class="py-2.5 px-4 text-slate-600">{{ $mk->sks }} SKS</td>
                                <td class="py-2.5 px-4 text-slate-600">Semester {{ $mk->semester }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-5 text-center text-slate-400">Belum ada mata kuliah ditambahkan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Daftar Nilai Mahasiswa yang Sudah Diinput -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Nilai Mahasiswa (Tervalidasi S)</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-500 bg-slate-100">
                            <tr>
                                <th class="py-3 px-4 rounded-l-lg">NIM</th>
                                <th class="py-3 px-4">Nama Mahasiswa</th>
                                <th class="py-3 px-4">Mata Kuliah</th>
                                <th class="py-3 px-4">Angka</th>
                                <th class="py-3 px-4">Huruf</th>
                                <th class="py-3 px-4 rounded-r-lg">S Signature</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($nilaiList as $row)
                            <tr>
                                <td class="py-3 px-4 font-bold text-slate-800">{{ $row->nim }}</td>
                                <td class="py-3 px-4 text-slate-700">{{ $row->nama_lengkap }}</td>
                                <td class="py-3 px-4 font-medium text-indigo-600">{{ $row->kode_mk }} — {{ $row->nama_mk }}</td>
                                <td class="py-3 px-4 font-semibold">{{ $row->nilai_angka ?? '-' }}</td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">
                                        {{ $row->nilai_huruf ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono text-[11px] text-slate-400">
                                    {{ Str::limit($row->integrity_hash, 24) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">Belum ada data nilai mahasiswa yang diinput.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <footer class="py-3.5 text-center text-xs text-slate-500 border-t border-slate-200 bg-white">
        &copy; {{ date('Y') }} AEGIS — Politeknik Negeri Medan. Portal Akademik Dosen.
    </footer>

</body>
</html>