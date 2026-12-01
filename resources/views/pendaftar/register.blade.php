<!DOCTYPE html>
<html lang="id" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendaftaran Magang - Magistra BPS Kota Surabaya</title>

    <!-- Tipografi Poppins: Bersih, Modern, & Mudah Dibaca -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet" />

    <script>
        (function () {
            const saved = localStorage.getItem('sibook_theme');
            if (saved === 'biru' || saved === 'hijau' || saved === 'oranye') {
                document.documentElement.setAttribute('data-theme', saved);
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
    </style>
</head>
<body x-data="{
          activeTheme: (['biru', 'hijau', 'oranye'].includes(localStorage.getItem('sibook_theme')) ? localStorage.getItem('sibook_theme') : 'biru'),
          setTheme(val) {
              this.activeTheme = val;
              localStorage.setItem('sibook_theme', val);
              document.documentElement.setAttribute('data-theme', val);
          }
      }"
      x-init="setTheme(activeTheme)"
      class="bg-[#F8FAFC] text-[#0F172A] min-h-screen py-8 sm:py-12 px-4">

    <div class="max-w-2xl mx-auto space-y-6">

        {{-- Navigasi Atas & Pemilih 3 Tema BPS --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 theme-hover-text transition py-1.5 px-3 rounded-xl bg-white border border-slate-200">
                &larr; Kembali ke Beranda
            </a>

            <div class="flex items-center gap-2.5">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-white border border-slate-200" role="group" aria-label="Pilih tema warna BPS">
                    <button type="button" @click="setTheme('biru')" :class="activeTheme === 'biru' ? 'ring-2 ring-[#0284C7] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#0284C7] transition cursor-pointer" title="Tema Biru BPS"></button>
                    <button type="button" @click="setTheme('hijau')" :class="activeTheme === 'hijau' ? 'ring-2 ring-[#16A34A] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#16A34A] transition cursor-pointer" title="Tema Hijau BPS"></button>
                    <button type="button" @click="setTheme('oranye')" :class="activeTheme === 'oranye' ? 'ring-2 ring-[#EA580C] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#EA580C] transition cursor-pointer" title="Tema Oranye BPS"></button>
                </div>

                <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#ECFDF5] text-[#059669] text-xs font-semibold">
                    Pendaftaran Dibuka
                </span>
            </div>
        </div>

        {{-- Header Formulir --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 text-center">
            <span class="inline-block px-3.5 py-1 rounded-full theme-soft text-xs font-semibold mb-3">
                Magistra • BPS Kota Surabaya
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                Formulir Pengajuan Magang
            </h1>
            <p class="text-sm text-slate-600 mt-2 max-w-lg mx-auto leading-relaxed">
                Lengkapi data diri, informasi akademik, dan dokumen persyaratan di bawah ini untuk mengajukan permohonan magang.
            </p>
        </div>

        {{-- Progres Kelengkapan Formulir --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex justify-between items-center text-sm text-slate-600 mb-2">
                <span class="font-medium">Kelengkapan Formulir</span>
                <span id="progressText" class="font-bold theme-text">0%</span>
            </div>
            <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                <div id="progressBar" class="h-full rounded-full theme-bg transition-all duration-300" style="width: 0%;"></div>
            </div>
        </div>

        {{-- Kartu Utama Formulir --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8">

            {{-- Alert Notifikasi Error --}}
            @if(session('error'))
                <div class="mb-6 p-4 bg-slate-50 border border-slate-300 border-l-4 border-l-[#0F172A] text-[#0F172A] text-sm rounded-xl flex items-start justify-between gap-3">
                    <span>{{ session('error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-slate-500 hover:text-[#0F172A] font-bold">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 sm:p-5 bg-slate-50 border border-slate-300 border-l-4 border-l-[#0F172A] text-[#0F172A] text-sm rounded-xl space-y-2">
                    <p class="font-semibold">Mohon periksa kembali isian Anda:</p>
                    <ul class="list-disc list-inside space-y-1 text-xs text-slate-700">
                        @foreach($errors->all() as $pesanError)
                            <li>{{ $pesanError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="formPendaftaran" action="{{ route('pendaftar.register.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
                @csrf

                {{-- ================= BAGIAN 1: DATA DIRI ================= --}}
                <section class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <span class="text-xs font-semibold theme-text block">Bagian 1</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Data Pribadi Calon Peserta</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Nama Lengkap --}}
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Nama Lengkap <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
                                   placeholder="Masukkan nama lengkap sesuai KTP / KTM"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('nama_lengkap')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Jenis Kelamin --}}
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Jenis Kelamin <span class="text-slate-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer">
                                    <input type="radio" name="jenis_kelamin" value="Laki-laki" required class="peer sr-only" {{ old('jenis_kelamin') == 'Laki-laki' ? 'checked' : '' }}>
                                    <div class="theme-peer-checked px-4 py-2.5 text-center rounded-xl border border-slate-200 text-sm font-medium text-slate-700 transition">
                                        Laki-laki
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="jenis_kelamin" value="Perempuan" required class="peer sr-only" {{ old('jenis_kelamin') == 'Perempuan' ? 'checked' : '' }}>
                                    <div class="theme-peer-checked px-4 py-2.5 text-center rounded-xl border border-slate-200 text-sm font-medium text-slate-700 transition">
                                        Perempuan
                                    </div>
                                </label>
                            </div>
                            @error('jenis_kelamin')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- No. HP --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                No. WhatsApp / HP <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="no_hp" value="{{ old('no_hp') }}" required inputmode="numeric"
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('no_hp')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Username Instagram --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Akun Instagram <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="username_ig" value="{{ old('username_ig') }}" required
                                   placeholder="@username"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('username_ig')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Link Pasfoto --}}
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Tautan Pasfoto Resmi (Google Drive) <span class="text-slate-500">*</span>
                            </label>
                            <input type="url" name="link_pasfoto" value="{{ old('link_pasfoto') }}" required
                                   placeholder="https://drive.google.com/..."
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            <p class="text-xs text-slate-500 mt-1">Pastikan akses tautan diatur ke "Siapa saja yang memiliki tautan" agar dapat diperiksa admin.</p>
                            @error('link_pasfoto')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- ================= BAGIAN 2: DATA AKADEMIK ================= --}}
                <section class="space-y-4 pt-2">
                    <div class="border-b border-slate-100 pb-3">
                        <span class="text-xs font-semibold theme-text block">Bagian 2</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Data Kampus &amp; Rencana Magang</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Universitas --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Perguruan Tinggi / Kampus <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="universitas" value="{{ old('universitas') }}" required
                                   placeholder="Nama universitas"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('universitas')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Program Studi --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Program Studi / Jurusan <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="program_studi" value="{{ old('program_studi') }}" required
                                   placeholder="Contoh: Statistika / Informatika"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('program_studi')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Dosen Pembimbing --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Nama Dosen Pembimbing <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="nama_dosen_pembimbing" value="{{ old('nama_dosen_pembimbing') }}" required
                                   placeholder="Nama lengkap & gelar dosen"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('nama_dosen_pembimbing')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- No. HP Dosen Pembimbing --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                No. HP Dosen Pembimbing <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="no_hp_dosen_pembimbing" value="{{ old('no_hp_dosen_pembimbing') }}" required inputmode="numeric"
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('no_hp_dosen_pembimbing')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Status Konversi SKS --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Konversi SKS <span class="text-slate-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_konversi" value="1" required class="peer sr-only" {{ old('status_konversi', '1') == '1' ? 'checked' : '' }}>
                                    <div class="theme-peer-checked px-3 py-2.5 text-center rounded-xl border border-slate-200 text-xs sm:text-sm font-medium text-slate-700 transition">
                                        Ya (Konversi SKS)
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_konversi" value="0" required class="peer sr-only" {{ old('status_konversi') === '0' ? 'checked' : '' }}>
                                    <div class="theme-peer-checked px-3 py-2.5 text-center rounded-xl border border-slate-200 text-xs sm:text-sm font-medium text-slate-700 transition">
                                        Tidak (Mandiri)
                                    </div>
                                </label>
                            </div>
                            @error('status_konversi')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Perangkat / Device --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Perangkat yang Dibawa <span class="text-slate-500">*</span>
                            </label>
                            <input type="text" name="device" value="{{ old('device') }}" required
                                   placeholder="Contoh: Laptop Windows / MacBook"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('device')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Periode Tanggal --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Tanggal Mulai Magang <span class="text-slate-500">*</span>
                            </label>
                            <input type="date" id="tanggalMulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('tanggal_mulai')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Tanggal Selesai Magang <span class="text-slate-500">*</span>
                            </label>
                            <input type="date" id="tanggalSelesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('tanggal_selesai')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Kotak Info Durasi Minimal --}}
                        <div id="durasiInfoBox" class="sm:col-span-2 text-sm p-4 rounded-xl border theme-border-soft theme-soft">
                            <p class="font-semibold text-[#0F172A]">Ketentuan Durasi Magang</p>
                            <p class="text-xs text-slate-700 leading-relaxed mt-1" id="durasiInfoDesc">
                                &bull; Berlaku untuk semua jalur (konversi SKS maupun jalur mandiri).<br>
                                &bull; Minimal <strong>65 hari kerja efektif</strong> (sekitar 3 bulan), tidak termasuk Sabtu, Minggu, dan hari libur nasional.
                            </p>
                            <p id="durasiKalkulasi" class="text-xs font-semibold text-[#059669] mt-2 hidden"></p>
                        </div>

                        {{-- ASURANSI KEGIATAN --}}
                        <div class="sm:col-span-2 space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                    Asuransi Kegiatan (Swasta/Pemerintah) <span class="text-slate-500">*</span>
                                </label>
                                <input type="text" name="asuransi_kegiatan" value="{{ old('asuransi_kegiatan') }}" required
                                       placeholder="Contoh: BPJS Ketenagakerjaan / Asuransi Kampus"
                                       class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                                @error('asuransi_kegiatan')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                    Tautan Bukti Asuransi (Google Drive / URL) <span class="text-slate-500">*</span>
                                </label>
                                <input type="url" name="link_bukti_asuransi" value="{{ old('link_bukti_asuransi') }}" required
                                       placeholder="https://drive.google.com/file/d/..."
                                       class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                                <p class="text-xs text-slate-500 mt-1">Pastikan akses tautan dapat dibuka oleh admin untuk pemeriksaan.</p>
                                @error('link_bukti_asuransi')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ================= BAGIAN 3: BERKAS ================= --}}
                <section class="space-y-4 pt-2">
                    <div class="border-b border-slate-100 pb-3">
                        <span class="text-xs font-semibold theme-text block">Bagian 3</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Unggah Berkas Persyaratan</h2>
                    </div>

                    <div class="p-4 bg-[#F8FAFC] border border-slate-200 rounded-xl text-sm text-slate-700 leading-relaxed">
                        <span class="font-semibold text-[#0F172A] block mb-1">Petunjuk Berkas</span>
                        Gabungkan Surat Pengantar Kampus, CV, dan Transkrip Nilai menjadi <strong>1 file PDF, ZIP, atau RAR</strong> (ukuran maksimal 5 MB).
                    </div>

                    {{-- Dropzone File --}}
                    <label id="dropzone" for="inputDokumen"
                           class="flex flex-col items-center justify-center p-7 border-2 border-dashed border-slate-300 rounded-2xl bg-[#F8FAFC] hover:bg-white cursor-pointer transition text-center">
                        <input type="file" id="inputDokumen" name="dokumen" required accept=".pdf,.zip,.rar" class="sr-only">
                        <p class="text-sm font-semibold text-[#0F172A]">Pilih file atau seret berkas ke sini</p>
                        <p class="text-xs text-slate-500 mt-1">Format diterima: PDF, ZIP, RAR (Maks. 5 MB)</p>
                    </label>
                    @error('dokumen')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror

                    {{-- Status File Terpilih --}}
                    <div id="fileInfo" class="hidden items-center justify-between p-3.5 theme-soft border theme-border-soft rounded-xl text-sm">
                        <div class="flex items-center gap-2.5 truncate">
                            <span class="font-semibold truncate text-[#0F172A]" id="fileName">-</span>
                            <span class="text-xs text-slate-600" id="fileSize">-</span>
                        </div>
                        <button type="button" id="btnHapusFile" class="text-xs text-slate-700 hover:text-[#0F172A] font-semibold ml-3 px-2.5 py-1 rounded-lg bg-white border border-slate-200">
                            Hapus
                        </button>
                    </div>
                </section>

                {{-- ================= BAGIAN 4: AKUN AKSES ================= --}}
                <section class="space-y-4 pt-2">
                    <div class="border-b border-slate-100 pb-3">
                        <span class="text-xs font-semibold theme-text block">Bagian 4</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Pembuatan Akun Login</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Email --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Alamat Email <span class="text-slate-500">*</span>
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}" required
                                   placeholder="nama@email.com"
                                   class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] transition">
                            @error('email')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Password --}}
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Kata Sandi Baru <span class="text-slate-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="password" id="inputPassword" name="password" required minlength="8"
                                       placeholder="Minimal 8 karakter"
                                       class="w-full text-sm bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 pr-16 text-[#0F172A] transition">
                                <button type="button" id="btnTogglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs font-medium text-slate-500 hover:text-[#0F172A]">
                                    <span id="ikonMataBuka">Lihat</span>
                                    <span id="ikonMataTutup" class="hidden">Tutup</span>
                                </button>
                            </div>

                            <div class="mt-2 hidden" id="barisKekuatan">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                        <div id="kekuatanBar" class="h-1.5 rounded-full transition-all duration-300" style="width: 0%;"></div>
                                    </div>
                                    <span id="kekuatanLabel" class="text-xs font-semibold text-slate-500">-</span>
                                </div>
                            </div>
                            @error('password')<p class="text-xs text-slate-700 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- ================= TOMBOL AKSI ================= --}}
                <div class="border-t border-slate-100 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <a href="{{ route('home') }}"
                       class="w-full sm:w-auto px-6 py-3 text-center text-sm font-medium text-slate-700 hover:text-[#0F172A] border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" id="btnKirim"
                            class="w-full sm:w-auto px-8 py-3.5 text-center text-sm font-semibold theme-btn-primary rounded-xl flex items-center justify-center gap-2 disabled:opacity-60">
                        <svg id="ikonSpinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span id="teksKirim">Kirim Pengajuan Magang</span>
                    </button>
                </div>
            </form>
        </div>

        <p class="text-center text-xs text-slate-500 pt-2">
            &copy; {{ date('Y') }} Badan Pusat Statistik Kota Surabaya
        </p>

    </div>

    {{-- Script Validasi & Interaksi --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form      = document.getElementById('formPendaftaran');
            const btnKirim  = document.getElementById('btnKirim');
            const teksKirim = document.getElementById('teksKirim');

            /* Progres Kelengkapan */
            const progressBar  = document.getElementById('progressBar');
            const progressText = document.getElementById('progressText');

            function perbaruiProgres() {
                const names = [...new Set([...form.querySelectorAll('[required]')].map(el => el.name))];
                let terisi = 0;

                names.forEach(name => {
                    const elemen = form.querySelectorAll(`[name="${name}"]`)[0];
                    if (elemen.type === 'radio') {
                        if (form.querySelector(`[name="${name}"]:checked`)) terisi++;
                    } else if (elemen.type === 'file') {
                        if (elemen.files.length > 0) terisi++;
                    } else if (elemen.value.trim() !== '') {
                        terisi++;
                    }
                });

                const persen = names.length ? Math.round((terisi / names.length) * 100) : 0;
                progressBar.style.width = persen + '%';
                progressText.textContent = persen + '%';
            }
            form.addEventListener('input', perbaruiProgres);
            form.addEventListener('change', perbaruiProgres);
            perbaruiProgres();

            /* Batas Tanggal & Validasi Durasi (Minimal 65 hari kerja efektif ≈ 3 bulan, berlaku semua status konversi) */
            const tanggalMulai   = document.getElementById('tanggalMulai');
            const tanggalSelesai = document.getElementById('tanggalSelesai');
            const durasiKalkulasi = document.getElementById('durasiKalkulasi');
            const hariIniISO     = new Date().toISOString().split('T')[0];

            /* Daftar hari libur nasional (sinkron dengan WorkdayService.php di backend) */
            const LIBUR_NASIONAL = new Set([
                // 2025
                '2025-01-01','2025-01-27','2025-01-28','2025-01-29',
                '2025-03-29','2025-03-30','2025-03-31','2025-04-01','2025-04-02',
                '2025-04-18','2025-04-19','2025-04-20',
                '2025-05-01','2025-05-12','2025-05-29',
                '2025-06-01','2025-06-06','2025-06-27',
                '2025-08-17','2025-09-05',
                '2025-12-25','2025-12-26',
                // 2026
                '2026-01-01','2026-01-16','2026-01-17','2026-02-17',
                '2026-03-19','2026-03-20','2026-03-21','2026-03-22','2026-03-23',
                '2026-04-02','2026-04-05',
                '2026-05-01','2026-05-02','2026-05-03','2026-05-14','2026-05-27',
                '2026-06-01','2026-06-17',
                '2026-08-17','2026-08-26',
                '2026-12-25','2026-12-26','2026-12-31',
                // 2027
                '2027-01-01','2027-01-05','2027-02-06',
                '2027-03-09','2027-03-10','2027-03-11','2027-03-26',
                '2027-04-25','2027-05-01','2027-05-03','2027-05-17',
                '2027-06-01','2027-06-07',
                '2027-08-16','2027-08-17',
                '2027-12-25',
            ]);

            const MIN_HARI_KERJA = 65;

            /** Cek apakah Date adalah hari kerja (bukan Sabtu/Minggu/libur) */
            function isHariKerja(d) {
                const dow = d.getDay(); // 0=Minggu, 6=Sabtu
                if (dow === 0 || dow === 6) return false;
                const iso = d.toISOString().split('T')[0];
                return !LIBUR_NASIONAL.has(iso);
            }

            /** Hitung hari kerja antara startDateStr dan endDateStr (inklusif) */
            function hitungHariKerja(startDateStr, endDateStr) {
                if (!startDateStr || !endDateStr) return 0;
                const start = new Date(startDateStr + 'T00:00:00');
                const end   = new Date(endDateStr   + 'T00:00:00');
                let count = 0, cur = new Date(start);
                while (cur <= end) {
                    if (isHariKerja(cur)) count++;
                    cur.setDate(cur.getDate() + 1);
                }
                return count;
            }

            /** Hitung tanggal selesai minimal dari startDateStr dengan target MIN_HARI_KERJA */
            function getMinSelesaiDate(startDateStr) {
                if (!startDateStr) return null;
                const cur   = new Date(startDateStr + 'T00:00:00');
                let count   = 0;
                while (count < MIN_HARI_KERJA) {
                    if (isHariKerja(cur)) count++;
                    if (count < MIN_HARI_KERJA) cur.setDate(cur.getDate() + 1);
                }
                return cur;
            }

            function formatTanggalID(d) {
                return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
            }

            function perbaruiBatasTanggalSelesai() {
                if (!tanggalMulai || !tanggalSelesai) return;

                if (tanggalMulai.value) {
                    const minDateObj = getMinSelesaiDate(tanggalMulai.value);
                    const minISO = minDateObj.toISOString().split('T')[0];
                    tanggalSelesai.min = minISO;

                    if (durasiKalkulasi) {
                        durasiKalkulasi.classList.remove('hidden');
                        const hariKerjaSkrg = tanggalSelesai.value
                            ? hitungHariKerja(tanggalMulai.value, tanggalSelesai.value)
                            : 0;
                        const cukup = hariKerjaSkrg >= MIN_HARI_KERJA;
                        durasiKalkulasi.className = `text-[11px] font-semibold mt-1 ${cukup ? 'text-emerald-700' : 'text-rose-600'}`;
                        durasiKalkulasi.innerHTML = `Selesai paling awal: <b>${formatTanggalID(minDateObj)}</b> (min. <b>${MIN_HARI_KERJA} hari kerja efektif</b>).`
                            + (tanggalSelesai.value ? ` Saat ini: <b>${hariKerjaSkrg} hari kerja</b>.` : '');
                    }

                    if (tanggalSelesai.value && tanggalSelesai.value < minISO) {
                        tanggalSelesai.setCustomValidity(`Periode magang minimal ${MIN_HARI_KERJA} hari kerja efektif (tidak termasuk Sabtu, Minggu & hari libur). Paling awal: ${formatTanggalID(minDateObj)}.`);
                    } else {
                        tanggalSelesai.setCustomValidity('');
                    }
                } else {
                    tanggalSelesai.min = hariIniISO;
                    if (durasiKalkulasi) durasiKalkulasi.classList.add('hidden');
                    tanggalSelesai.setCustomValidity('');
                }
            }

            if (tanggalMulai) {
                tanggalMulai.min = hariIniISO;
                tanggalMulai.addEventListener('change', perbaruiBatasTanggalSelesai);
            }
            if (tanggalSelesai) {
                tanggalSelesai.addEventListener('change', perbaruiBatasTanggalSelesai);
            }

            const radiosKonversi = form.querySelectorAll('input[name="status_konversi"]');
            radiosKonversi.forEach(r => r.addEventListener('change', perbaruiBatasTanggalSelesai));
            perbaruiBatasTanggalSelesai();

            /* Dropzone File */
            const dropzone   = document.getElementById('dropzone');
            const inputDok   = document.getElementById('inputDokumen');
            const fileInfo   = document.getElementById('fileInfo');
            const fileNameEl = document.getElementById('fileName');
            const fileSizeEl = document.getElementById('fileSize');

            function tampilkanFile(file) {
                if (!file) return;
                fileNameEl.textContent = file.name;
                fileSizeEl.textContent = '(' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
                fileInfo.classList.remove('hidden');
                fileInfo.classList.add('flex');
            }

            inputDok.addEventListener('change', function () {
                if (this.files.length > 0) tampilkanFile(this.files[0]);
            });

            ['dragover', 'dragenter'].forEach(ev => dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                dropzone.classList.add('theme-border', 'theme-soft');
            }));

            ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                dropzone.classList.remove('theme-border', 'theme-soft');
            }));

            dropzone.addEventListener('drop', function (e) {
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    inputDok.files = files;
                    tampilkanFile(files[0]);
                    perbaruiProgres();
                }
            });

            document.getElementById('btnHapusFile').addEventListener('click', function () {
                inputDok.value = '';
                fileInfo.classList.add('hidden');
                fileInfo.classList.remove('flex');
                perbaruiProgres();
            });

            /* Toggle Password */
            const inputPassword = document.getElementById('inputPassword');
            const ikonBuka  = document.getElementById('ikonMataBuka');
            const ikonTutup = document.getElementById('ikonMataTutup');

            document.getElementById('btnTogglePassword').addEventListener('click', function () {
                const tampil = inputPassword.type === 'password';
                inputPassword.type = tampil ? 'text' : 'password';
                ikonBuka.classList.toggle('hidden', tampil);
                ikonTutup.classList.toggle('hidden', !tampil);
            });

            /* Kekuatan Password */
            const barisKekuatan = document.getElementById('barisKekuatan');
            const kekuatanBar   = document.getElementById('kekuatanBar');
            const kekuatanLabel = document.getElementById('kekuatanLabel');

            inputPassword.addEventListener('input', function () {
                const v = inputPassword.value;
                barisKekuatan.classList.toggle('hidden', v.length === 0);

                let skor = 0;
                if (v.length >= 8) skor++;
                if (/[A-Z]/.test(v)) skor++;
                if (/[0-9]/.test(v)) skor++;
                if (/[^A-Za-z0-9]/.test(v)) skor++;

                const tingkat = [
                    { w: '25%',  c: 'bg-rose-500',    t: 'LEMAH' },
                    { w: '50%',  c: 'bg-amber-500',   t: 'CUKUP' },
                    { w: '75%',  c: 'bg-blue-500',    t: 'BAIK' },
                    { w: '100%', c: 'bg-emerald-500', t: 'KUAT' },
                ][Math.max(0, skor - 1)] || { w: '0%', c: 'bg-zinc-300', t: '-' };

                kekuatanBar.className = 'h-1 rounded-full transition-all duration-300 ' + tingkat.c;
                kekuatanBar.style.width = v.length ? tingkat.w : '0%';
                kekuatanLabel.textContent = v.length ? tingkat.t : '-';
            });

            /* Anti Double Submit */
            form.addEventListener('submit', function () {
                if (btnKirim.disabled) return;
                btnKirim.disabled = true;
                teksKirim.textContent = 'MEMPROSES...';
                document.getElementById('ikonSpinner').classList.remove('hidden');
            });
        });
    </script>
</body>
</html>
