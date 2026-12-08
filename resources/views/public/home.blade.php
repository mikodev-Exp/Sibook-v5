<!DOCTYPE html>
<html lang="id" class="scroll-smooth" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MAGISTRA - Sistem Informasi Manajemen Magang BPS Kota Surabaya</title>

    <!-- Tipografi Poppins: Bersih, Modern, & Mudah Dibaca -->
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
        [x-cloak] { display: none !important; }
        html, body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
    </style>
</head>
<body x-data="{
          mobileMenu: false,
          activeTheme: (['biru', 'hijau', 'oranye'].includes(localStorage.getItem('magistra_theme')) ? localStorage.getItem('magistra_theme') : 'biru'),
          setTheme(val) {
              this.activeTheme = val;
              localStorage.setItem('magistra_theme', val);
              document.documentElement.setAttribute('data-theme', val);
          }
      }"
      x-init="setTheme(activeTheme)"
      @keydown.escape.window="mobileMenu = false"
      class="bg-[#F8FAFC] text-[#0F172A] flex flex-col min-h-screen antialiased">

    <!-- Header Minimalis -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex justify-between items-center gap-4">
            {{-- Brand --}}
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <div class="bg-[#F8FAFC] rounded-xl p-1.5 border border-slate-200 flex items-center justify-center shrink-0">
                    <x-logo-bps class="h-6 sm:h-7 w-auto object-contain" />
                </div>
                <div class="leading-tight">
                    <span class="text-lg font-bold tracking-tight text-[#0F172A] block">MAGISTRA</span>
                    <span class="text-xs text-slate-500 hidden sm:block">Magang di BPS Kota Surabaya</span>
                </div>
            </a>

            {{-- Navigasi Desktop --}}
            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-600">
                <a href="#persyaratan" class="theme-hover-text transition">Persyaratan</a>
                <a href="#alur" class="theme-hover-text transition">Alur Pengajuan</a>
                <a href="#fitur" class="theme-hover-text transition">Fasilitas</a>
            </nav>

            {{-- Pemilih 3 Tema BPS + Aksi Auth --}}
            <div class="flex items-center gap-2.5 sm:gap-3">
                {{-- Pill 3 Tema BPS (Biru, Hijau, Oranye) --}}
                <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-[#F8FAFC] border border-slate-200" role="group" aria-label="Pilih tema warna BPS">
                    <button type="button"
                            @click="setTheme('biru')"
                            :class="activeTheme === 'biru' ? 'ring-2 ring-[#0284C7] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'"
                            class="w-4 h-4 rounded-full bg-[#0284C7] transition cursor-pointer"
                            title="Tema Biru BPS"
                            aria-label="Tema Biru BPS"></button>
                    <button type="button"
                            @click="setTheme('hijau')"
                            :class="activeTheme === 'hijau' ? 'ring-2 ring-[#16A34A] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'"
                            class="w-4 h-4 rounded-full bg-[#16A34A] transition cursor-pointer"
                            title="Tema Hijau BPS"
                            aria-label="Tema Hijau BPS"></button>
                    <button type="button"
                            @click="setTheme('oranye')"
                            :class="activeTheme === 'oranye' ? 'ring-2 ring-[#EA580C] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'"
                            class="w-4 h-4 rounded-full bg-[#EA580C] transition cursor-pointer"
                            title="Tema Oranye BPS"
                            aria-label="Tema Oranye BPS"></button>
                </div>

                @auth
                    <a href="{{ route('dashboard') }}"
                       class="hidden sm:inline-flex items-center px-4 py-2 rounded-xl theme-btn-primary text-sm font-semibold">
                        Masuk Dashboard
                    </a>
                @else
                    <a href="{{ route('pendaftar.login') }}"
                       class="hidden sm:inline-flex px-3.5 py-2 rounded-xl text-sm font-medium text-slate-700 border border-slate-200 theme-hover-soft transition">
                        Cek Status
                    </a>
                    <a href="{{ route('login') }}"
                       class="hidden sm:inline-flex px-3.5 py-2 rounded-xl text-sm font-medium text-slate-700 theme-hover-soft transition">
                        Masuk
                    </a>
                    <a href="{{ route('pendaftar.register') }}"
                       class="hidden sm:inline-flex items-center px-4 py-2 rounded-xl theme-btn-primary text-sm font-semibold">
                        Ajukan Magang
                    </a>
                @endauth

                {{-- Tombol Menu Mobile --}}
                <button type="button"
                        @click="mobileMenu = !mobileMenu"
                        aria-label="Buka menu navigasi"
                        class="md:hidden inline-flex items-center justify-center w-11 h-11 -mr-2 rounded-xl text-slate-700 hover:bg-slate-100 focus:outline-none">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Menu Mobile Dropdown --}}
        <div x-show="mobileMenu"
             x-cloak
             x-transition
             class="md:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-2">
            <a href="#persyaratan" @click="mobileMenu = false" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 theme-hover-soft">
                Persyaratan
            </a>
            <a href="#alur" @click="mobileMenu = false" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 theme-hover-soft">
                Alur Pengajuan
            </a>
            <a href="#fitur" @click="mobileMenu = false" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 theme-hover-soft">
                Fasilitas
            </a>

            {{-- Pilihan 3 Tema BPS di Mobile --}}
            <div class="pt-3 border-t border-slate-100">
                <p class="text-xs font-medium text-slate-500 px-1 mb-2">Tema Warna BPS</p>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button"
                            @click="setTheme('biru')"
                            class="flex items-center justify-center gap-2 py-2 px-2.5 rounded-xl border text-xs font-medium transition"
                            :class="activeTheme === 'biru' ? 'border-[#0284C7] bg-[#F0F9FF] text-[#0284C7] font-semibold' : 'border-slate-200 text-slate-600'">
                        <span class="w-3 h-3 rounded-full bg-[#0284C7]"></span>
                        <span>Biru</span>
                    </button>
                    <button type="button"
                            @click="setTheme('hijau')"
                            class="flex items-center justify-center gap-2 py-2 px-2.5 rounded-xl border text-xs font-medium transition"
                            :class="activeTheme === 'hijau' ? 'border-[#16A34A] bg-[#F0FDF4] text-[#16A34A] font-semibold' : 'border-slate-200 text-slate-600'">
                        <span class="w-3 h-3 rounded-full bg-[#16A34A]"></span>
                        <span>Hijau</span>
                    </button>
                    <button type="button"
                            @click="setTheme('oranye')"
                            class="flex items-center justify-center gap-2 py-2 px-2.5 rounded-xl border text-xs font-medium transition"
                            :class="activeTheme === 'oranye' ? 'border-[#EA580C] bg-[#FFF7ED] text-[#EA580C] font-semibold' : 'border-slate-200 text-slate-600'">
                        <span class="w-3 h-3 rounded-full bg-[#EA580C]"></span>
                        <span>Oranye</span>
                    </button>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex flex-col gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="w-full text-center px-4 py-2.5 rounded-xl theme-btn-primary text-sm font-semibold">
                        Masuk Dashboard
                    </a>
                @else
                    <a href="{{ route('pendaftar.login') }}" class="w-full text-center px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-medium">
                        Cek Status Pendaftaran
                    </a>
                    <a href="{{ route('login') }}" class="w-full text-center px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-medium">
                        Masuk
                    </a>
                    <a href="{{ route('pendaftar.register') }}" class="w-full text-center px-4 py-2.5 rounded-xl theme-btn-primary text-sm font-semibold">
                        Ajukan Magang
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        <!-- Hero Section -->
        <section class="bg-white border-b border-slate-200 py-12 sm:py-16 lg:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">

                    {{-- Kolom Narasi --}}
                    <div class="lg:col-span-5">
                        <span class="inline-block px-3.5 py-1 rounded-full theme-soft text-xs font-semibold mb-4">
                            MAGISTRA &mdash; Magang di BPS Kota Surabaya
                        </span>

                        <h1 class="text-3xl sm:text-4xl lg:text-[40px] font-bold text-[#0F172A] tracking-tight leading-tight mb-5">
                            Tumbuh, Berkontribusi, dan Berkarya <span class="theme-text">Melalui Data.</span>
                        </h1>

                        <div class="space-y-3.5 text-base text-slate-600 max-w-xl leading-relaxed mb-7">
                            <p>
                                Jelajahi pengalaman magang nyata di BPS Kota Surabaya melalui MAGISTRA. Terlibat langsung dalam pengumpulan, pengolahan, dan analisis data untuk menghasilkan informasi yang mendukung pembangunan Kota Surabaya.
                            </p>
                            <p class="pl-4 border-l-2 theme-border font-semibold text-[#0F172A]">
                                Saatnya belajar, berkolaborasi, dan menciptakan dampak melalui data.
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center justify-center px-6 py-3.5 theme-btn-primary rounded-xl font-semibold text-sm">
                                    Masuk ke Dashboard
                                </a>
                            @else
                                <a href="{{ route('pendaftar.register') }}"
                                   class="inline-flex items-center justify-center px-6 py-3.5 theme-btn-primary rounded-xl font-semibold text-sm">
                                    Ajukan Permohonan Magang
                                </a>
                                <a href="{{ route('pendaftar.login') }}"
                                   class="inline-flex items-center justify-center px-5 py-3.5 bg-white text-[#0F172A] border border-slate-300 rounded-xl theme-hover-soft transition font-semibold text-sm">
                                    Cek Status Pendaftaran
                                </a>
                            @endauth

                            <a href="#persyaratan"
                               class="inline-flex items-center justify-center px-5 py-3.5 bg-white text-slate-700 border border-slate-200 rounded-xl hover:bg-[#F8FAFC] transition font-medium text-sm">
                                Lihat Persyaratan
                            </a>
                        </div>

                        {{-- Ringkasan Singkat --}}
                        <div class="mt-9 pt-6 border-t border-slate-100 grid grid-cols-2 gap-4 max-w-sm text-sm">
                            <div>
                                <span class="block font-bold text-[#0F172A]">Surabaya</span>
                                <span class="text-xs text-slate-500">Jawa Timur</span>
                            </div>
                            <div>
                                <span class="block font-bold text-[#059669]">Transparan</span>
                                <span class="text-xs text-slate-500">Seleksi Resmi BPS</span>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Galeri Foto Interaktif (Auto-Slide & Swipe) --}}
                    <div class="lg:col-span-7">
                        @php
                            $slides = !empty($fotoMagang) ? $fotoMagang : [asset('images/hero-image.jpeg')];
                        @endphp
                        <div class="bg-[#F8FAFC] rounded-2xl p-4 sm:p-5 border border-slate-200"
                             x-data="{
                                 slides: @js($slides),
                                 current: 0,
                                 timer: null,
                                 touchStartX: 0,
                                 init() {
                                     this.start();
                                 },
                                 start() {
                                     if (this.slides.length <= 1) return;
                                     this.stop();
                                     this.timer = setInterval(() => this.next(), 4000);
                                 },
                                 stop() {
                                     if (this.timer) {
                                         clearInterval(this.timer);
                                         this.timer = null;
                                     }
                                 },
                                 next() {
                                     this.current = (this.current + 1) % this.slides.length;
                                 },
                                 prev() {
                                     this.current = (this.current - 1 + this.slides.length) % this.slides.length;
                                 },
                                 goTo(index) {
                                     this.current = index;
                                     this.start();
                                 },
                                 onTouchStart(e) {
                                     this.touchStartX = e.changedTouches[0].clientX;
                                     this.stop();
                                 },
                                 onTouchEnd(e) {
                                     const diff = e.changedTouches[0].clientX - this.touchStartX;
                                     if (diff > 40) this.prev();
                                     else if (diff < -40) this.next();
                                     this.start();
                                 }
                             }"
                             @mouseenter="stop()"
                             @mouseleave="start()">

                            {{-- Slider Viewport Lebih Panjang & Lebar --}}
                            <div class="relative h-72 sm:h-96 lg:h-[440px] w-full rounded-xl overflow-hidden bg-slate-200 select-none group"
                                 @touchstart.passive="onTouchStart($event)"
                                 @touchend.passive="onTouchEnd($event)">

                                {{-- Track Geser Horizontal --}}
                                <div class="flex h-full w-full transition-transform duration-500 ease-out"
                                     :style="'transform: translateX(-' + (current * 100) + '%)'">
                                    <template x-for="(src, idx) in slides" :key="idx">
                                        <div class="w-full h-full flex-shrink-0 relative">
                                            <img :src="src"
                                                 :alt="'Dokumentasi Kegiatan Magang BPS Surabaya ' + (idx + 1)"
                                                 class="w-full h-full object-cover">
                                        </div>
                                    </template>
                                </div>

                                {{-- Logo BPS --}}
                                <div class="absolute top-3 right-3 bg-white/95 rounded-xl p-2 border border-slate-200 pointer-events-none">
                                    <x-logo-bps class="h-5 w-auto object-contain" />
                                </div>

                                {{-- Tombol Geser Kiri / Kanan --}}
                                <template x-if="slides.length > 1">
                                    <div>
                                        <button type="button"
                                                @click="prev(); start();"
                                                aria-label="Foto sebelumnya"
                                                class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-[#0F172A] border border-slate-200 flex items-center justify-center shadow-sm transition opacity-90 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                            </svg>
                                        </button>
                                        <button type="button"
                                                @click="next(); start();"
                                                aria-label="Foto berikutnya"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-[#0F172A] border border-slate-200 flex items-center justify-center shadow-sm transition opacity-90 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    </div>
                                </template>

                                {{-- Indikator Slide di Bawah --}}
                                <template x-if="slides.length > 1">
                                    <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/90 border border-slate-200">
                                        <template x-for="(src, idx) in slides" :key="'dot-' + idx">
                                            <button type="button"
                                                    @click="goTo(idx)"
                                                    :aria-label="'Lihat foto ' + (idx + 1)"
                                                    class="h-2 rounded-full transition-all duration-300"
                                                    :class="current === idx ? 'w-6 theme-bg' : 'w-2 bg-slate-300 hover:bg-slate-400'"></button>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            {{-- Info Ringkas Bawah Foto --}}
                            <div class="pt-4 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs text-slate-500">Edisi {{ date('Y') }}</p>
                                        <h2 class="text-sm sm:text-base font-semibold text-[#0F172A]">Kegiatan Magang BPS Kota Surabaya</h2>
                                    </div>
                                    <span class="text-xs font-semibold text-[#059669] px-3 py-1 rounded-full bg-[#ECFDF5] shrink-0">
                                        {{ ($requirementData['status'] ?? 'soon') === 'open' ? 'Pendaftaran Dibuka' : (($requirementData['status'] ?? 'soon') === 'soon' ? 'Segera Dibuka' : 'Pendaftaran Ditutup') }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-sm">
                                    <div class="p-3 rounded-xl bg-white border border-slate-200">
                                        <span class="text-xs text-slate-500 block">Lokasi Magang</span>
                                        <span class="font-bold text-[#0F172A]">BPS Kota Surabaya</span>
                                    </div>
                                    <div class="p-3 rounded-xl bg-white border border-slate-200">
                                        <span class="text-xs text-slate-500 block">Mahasiswa Aktif</span>
                                        <span class="font-bold theme-text">{{ $requirementData['total_active'] ?? 0 }} Orang</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Persyaratan Magang -->
        <section id="persyaratan" class="py-16 sm:py-20 bg-[#F8FAFC]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                {{-- Header Section --}}
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 pb-5 border-b border-slate-200">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1.5">Informasi Pendaftaran</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                            Persyaratan Magang
                        </h2>
                    </div>
                    <p class="text-sm text-slate-600 max-w-md">
                        Ketentuan dan syarat umum yang harus dipenuhi calon peserta sebelum mengajukan permohonan magang di BPS Kota Surabaya.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

                    {{-- 1. Kartu Ringkasan Status & Catatan --}}
                    <div class="lg:col-span-4 bg-white rounded-2xl p-6 sm:p-7 border border-slate-200 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    @if(($requirementData['status'] ?? 'soon') === 'open')
                                        <span class="inline-block px-3 py-1 rounded-full bg-[#ECFDF5] text-[#059669] text-xs font-semibold">
                                            Status: Dibuka
                                        </span>
                                    @elseif(($requirementData['status'] ?? 'soon') === 'soon')
                                        <span class="inline-block px-3 py-1 rounded-full theme-soft text-xs font-semibold">
                                            Status: Segera Dibuka
                                        </span>
                                    @else
                                        <span class="inline-block px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                                            Status: Ditutup
                                        </span>
                                    @endif

                                    <h3 class="text-lg sm:text-xl font-bold tracking-tight mt-4 text-[#0F172A]">
                                        Ketentuan Pendaftaran
                                    </h3>
                                    <p class="text-sm text-slate-500 mt-1 leading-relaxed">
                                        Pastikan seluruh persyaratan dan tautan dokumen telah disiapkan dengan lengkap.
                                    </p>
                                </div>

                                <div class="bg-[#F8FAFC] rounded-xl p-2.5 border border-slate-200 shrink-0" title="Badan Pusat Statistik Kota Surabaya">
                                    <x-logo-bps class="h-7 w-auto object-contain" />
                                </div>
                            </div>

                            @if(!empty($requirementData['status_note']))
                                <div class="mt-5 px-4 py-3 rounded-xl theme-soft border theme-border-soft text-sm leading-relaxed">
                                    {{ $requirementData['status_note'] }}
                                </div>
                            @endif

                            @if(!empty($requirementData['requirements_note']))
                                <div class="mt-4 text-xs sm:text-sm text-slate-600 leading-relaxed bg-[#F8FAFC] p-4 rounded-xl border border-slate-200">
                                    <span class="text-[#0F172A] font-semibold block mb-1">Catatan Tambahan</span>
                                    {{ $requirementData['requirements_note'] }}
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 pt-5 border-t border-slate-100">
                            @auth
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center justify-center w-full px-5 py-3 theme-btn-primary rounded-xl font-semibold text-sm">
                                    Masuk ke Dashboard
                                </a>
                            @else
                                <a href="{{ route('pendaftar.register') }}"
                                   class="inline-flex items-center justify-center w-full px-5 py-3 theme-btn-primary rounded-xl font-semibold text-sm">
                                    Ajukan Magang Sekarang
                                </a>
                            @endauth
                        </div>
                    </div>

                    {{-- 2. Kartu Daftar Persyaratan Umum --}}
                    <div class="lg:col-span-8 bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 flex flex-col justify-between">
                        <div>
                            <div class="pb-4 mb-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-lg sm:text-xl font-bold text-[#0F172A]">Persyaratan Umum</h3>
                                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Kriteria calon peserta magang BPS Kota Surabaya</p>
                                </div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#F8FAFC] border border-slate-200 text-xs font-medium text-slate-600 self-start sm:self-auto">
                                    {{ count($requirementData['requirements'] ?? []) }} Poin Ketentuan
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                @forelse($requirementData['requirements'] ?? [] as $idx => $req)
                                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-slate-200/80 flex items-start gap-3">
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg theme-soft text-xs font-bold shrink-0 tabular-nums">
                                            {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                        <p class="text-sm text-slate-700 leading-relaxed pt-0.5">{{ $req }}</p>
                                    </div>
                                @empty
                                    <div class="sm:col-span-2 py-8 text-center text-sm text-slate-500">
                                        Belum ada kriteria persyaratan yang ditentukan.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
                            <span>Seluruh proses pendaftaran dilakukan secara daring melalui portal resmi ini.</span>
                            <span>
                                Diperbarui:
                                <strong class="font-medium text-slate-700">
                                    @php
                                        $lu = $requirementData['last_updated'] ?? null;
                                        $formattedDate = $lu instanceof \Carbon\Carbon
                                            ? $lu->translatedFormat('d F Y, H:i')
                                            : (\Carbon\Carbon::parse($lu ?? now())->translatedFormat('d F Y, H:i'));
                                    @endphp
                                    {{ $formattedDate }} WIB
                                </strong>
                            </span>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Alur Pendaftaran -->
        <section id="alur" class="py-16 sm:py-20 bg-white border-t border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 pb-5 border-b border-slate-200">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1.5">Alur Pendaftaran</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Tahapan Pengajuan Magang</h2>
                    </div>
                    <a href="{{ route('alur') }}" class="text-sm font-semibold theme-text hover:opacity-80 transition">
                        Lihat panduan lengkap &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5">
                    @foreach([
                        ['no' => '01', 'title' => 'Registrasi Akun', 'desc' => 'Buat akun pendaftar dan lengkapi profil identitas mahasiswa asal perguruan tinggi.'],
                        ['no' => '02', 'title' => 'Unggah Dokumen', 'desc' => 'Lengkapi berkas wajib: surat pengantar kampus, CV terbaru, dan transkrip nilai.'],
                        ['no' => '03', 'title' => 'Verifikasi Berkas', 'desc' => 'Tim BPS Kota Surabaya menelaah kelengkapan dokumen dan ketersediaan kuota.'],
                        ['no' => '04', 'title' => 'Wawancara dan Ujian', 'desc' => 'Peserta yang lolos verifikasi berkas mengikuti seleksi ujian dan wawancara bersama tim BPS Kota Surabaya.'],
                        ['no' => '05', 'title' => 'Aktif Magang', 'desc' => 'Setelah disetujui, akun otomatis aktif untuk akses presensi dan logbook harian.'],
                    ] as $step)
                        <div class="bg-[#F8FAFC] p-5 rounded-2xl border border-slate-200 flex flex-col justify-between">
                            <div>
                                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl theme-bg text-white text-sm font-bold mb-4 transition-colors">
                                    {{ $step['no'] }}
                                </span>
                                <h3 class="text-base font-bold text-[#0F172A] mb-2">{{ $step['title'] }}</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $step['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Fasilitas Mahasiswa Magang -->
        <section id="fitur" class="py-16 sm:py-20 bg-[#F8FAFC] border-t border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 pb-5 border-b border-slate-200">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1.5">Fasilitas Sistem</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Layanan Mahasiswa Magang</h2>
                    </div>
                    <p class="text-sm text-slate-600 max-w-md">
                        Kemudahan administrasi harian selama menjalani program magang di BPS Kota Surabaya.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                    <div class="p-6 sm:p-8 bg-white rounded-2xl border border-slate-200 flex flex-col justify-between">
                        <div>
                            <span class="text-xs font-semibold theme-text block mb-2">Kehadiran</span>
                            <h3 class="text-lg sm:text-xl font-bold text-[#0F172A] mb-2.5">Presensi Lokasi GPS</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                Pencatatan jam masuk dan pulang terverifikasi titik koordinat lokasi kantor BPS Kota Surabaya.
                            </p>
                        </div>
                    </div>

                    <div class="p-6 sm:p-8 bg-white rounded-2xl border border-slate-200 flex flex-col justify-between">
                        <div>
                            <span class="text-xs font-semibold theme-text block mb-2">Aktivitas</span>
                            <h3 class="text-lg sm:text-xl font-bold text-[#0F172A] mb-2.5">Logbook Digital</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                Pencatatan kegiatan harian per tim kerja yang langsung terhubung dengan verifikasi pembimbing.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer Minimalis -->
    <footer class="bg-white text-slate-600 py-10 border-t border-slate-200 text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <span class="text-base font-bold text-[#0F172A] block">MAGISTRA</span>
                <span class="text-xs text-slate-500">Badan Pusat Statistik Kota Surabaya &copy; {{ date('Y') }}</span>
            </div>

            <div class="flex flex-wrap gap-6 text-sm font-medium">
                <a href="https://surabayakota.bps.go.id" target="_blank" rel="noopener noreferrer" class="theme-hover-text transition">Portal BPS</a>
                <a href="https://sps.bps.go.id" target="_blank" rel="noopener noreferrer" class="theme-hover-text transition">Layanan SPS</a>
                <a href="mailto:bps3578@bps.go.id" class="theme-hover-text transition">Kontak</a>
            </div>
        </div>
    </footer>

    {{-- Script Animasi Count-Up & Progress Bar --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefersReducedMotion) return;

            const progressBars = document.querySelectorAll('.progress-bar-animated');
            if (progressBars.length > 0 && 'IntersectionObserver' in window) {
                const progressObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const bar = entry.target;
                            bar.style.width = bar.getAttribute('data-width') || '0%';
                            observer.unobserve(bar);
                        }
                    });
                }, { threshold: 0.2 });

                progressBars.forEach(bar => progressObserver.observe(bar));
            }
        });
    </script>
</body>
</html>
