<!DOCTYPE html>
<html lang="id" class="scroll-smooth" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alur Pengajuan Magang - MAGISTRA BPS Kota Surabaya</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet" />

    <script>
        (function () {
            const saved = localStorage.getItem('magistra_theme');
            if (saved === 'biru' || saved === 'hijau' || saved === 'oranye') {
                document.documentElement.setAttribute('data-theme', saved);
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body { font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    </style>
</head>
<body x-data="{
          activeTheme: (['biru', 'hijau', 'oranye'].includes(localStorage.getItem('magistra_theme')) ? localStorage.getItem('magistra_theme') : 'biru'),
          setTheme(val) {
              this.activeTheme = val;
              localStorage.setItem('magistra_theme', val);
              document.documentElement.setAttribute('data-theme', val);
          }
      }"
      x-init="setTheme(activeTheme)"
      class="bg-[#F8FAFC] text-[#0F172A] flex flex-col min-h-screen antialiased">
    <!-- Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex justify-between items-center gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <div class="bg-[#F8FAFC] rounded-xl p-1.5 border border-slate-200 flex items-center justify-center shrink-0">
                    <x-logo-bps class="h-6 sm:h-7 w-auto object-contain" />
                </div>
                <div class="leading-tight">
                    <span class="text-lg font-bold tracking-tight text-[#0F172A] block">MAGISTRA</span>
                    <span class="text-xs text-slate-500 hidden sm:block">BPS Kota Surabaya</span>
                </div>
            </a>

            <div class="flex items-center gap-3">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-[#F8FAFC] border border-slate-200" role="group" aria-label="Pilih tema warna BPS">
                    <button type="button" @click="setTheme('biru')" :class="activeTheme === 'biru' ? 'ring-2 ring-[#0284C7] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#0284C7] transition cursor-pointer" title="Tema Biru BPS"></button>
                    <button type="button" @click="setTheme('hijau')" :class="activeTheme === 'hijau' ? 'ring-2 ring-[#16A34A] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#16A34A] transition cursor-pointer" title="Tema Hijau BPS"></button>
                    <button type="button" @click="setTheme('oranye')" :class="activeTheme === 'oranye' ? 'ring-2 ring-[#EA580C] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#EA580C] transition cursor-pointer" title="Tema Oranye BPS"></button>
                </div>

                <a href="{{ route('home') }}" class="text-sm font-medium text-slate-600 theme-hover-text transition whitespace-nowrap">
                    &larr; Kembali
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 py-12 sm:py-16 px-4 sm:px-6 max-w-4xl mx-auto w-full">
        <div class="mb-10 pb-6 border-b border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1.5">Panduan Resmi</p>
            <h1 class="text-2xl sm:text-4xl font-bold text-[#0F172A] tracking-tight">Alur Pengajuan Magang</h1>
            <p class="text-sm sm:text-base text-slate-600 mt-2">
                Badan Pusat Statistik Kota Surabaya &bull; Penerimaan Terpadu Mahasiswa Magang
            </p>
        </div>

        <div class="space-y-5">
            @foreach([
                [
                    'no' => '01',
                    'label' => 'Tahap Pertama',
                    'title' => 'Registrasi Akun Calon Pendaftar',
                    'desc' => 'Daftarkan diri menggunakan alamat email aktif. Pastikan data identitas awal sesuai dengan data resmi mahasiswa di perguruan tinggi asal.',
                    'done' => false,
                ],
                [
                    'no' => '02',
                    'label' => 'Tahap Kedua',
                    'title' => 'Unggah Berkas Persyaratan',
                    'desc' => 'Lengkapi formulir permohonan magang, tentukan rencana periode minimal (3 bulan untuk konversi SKS atau 2,5 bulan jalur mandiri), serta unggah berkas wajib (Surat Pengantar Kampus, CV, Transkrip Nilai, dan Pasfoto).',
                    'done' => false,
                ],
                [
                    'no' => '03',
                    'label' => 'Tahap Ketiga',
                    'title' => 'Verifikasi Berkas oleh Admin BPS',
                    'desc' => 'Admin menelaah kelengkapan berkas serta ketersediaan kuota jurusan. Calon peserta dapat memantau status pengajuan secara langsung melalui dashboard akun pendaftar.',
                    'done' => false,
                ],
                [
                    'no' => '04',
                    'label' => 'Tahap Keempat',
                    'title' => 'Wawancara dan Ujian',
                    'desc' => 'Calon peserta yang dinyatakan lolos verifikasi berkas mengikuti tahapan seleksi ujian dan wawancara bersama tim BPS Kota Surabaya.',
                    'done' => false,
                ],
                [
                    'no' => '05',
                    'label' => 'Tahap Akhir',
                    'title' => 'Persetujuan & Hak Akses Peserta Magang',
                    'desc' => 'Setelah disetujui, akun pendaftar otomatis aktif sebagai Mahasiswa Magang dengan akses penuh ke fitur Presensi Lokasi, Presensi Lembur, dan Logbook Harian.',
                    'done' => true,
                ],
            ] as $stage)
                <div class="p-6 sm:p-7 bg-white rounded-2xl border border-slate-200 flex flex-col sm:flex-row gap-5">
                    <div class="w-11 h-11 rounded-xl {{ $stage['done'] ? 'bg-[#059669]' : 'theme-bg' }} text-white flex items-center justify-center text-base font-bold shrink-0">
                        {{ $stage['no'] }}
                    </div>
                    <div>
                        <span class="text-xs font-semibold {{ $stage['done'] ? 'text-[#059669]' : 'theme-text' }}">{{ $stage['label'] }}</span>
                        <h2 class="text-lg font-bold text-[#0F172A] mt-0.5 mb-2">{{ $stage['title'] }}</h2>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $stage['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-10 text-center">
            <a href="{{ route('pendaftar.register') }}"
               class="inline-flex items-center justify-center px-7 py-3.5 rounded-xl theme-btn-primary font-semibold text-sm">
                Mulai Pengajuan Magang Sekarang
            </a>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 border-t border-slate-200 bg-white text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} Badan Pusat Statistik Kota Surabaya
    </footer>
</body>
</html>
