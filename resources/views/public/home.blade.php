<!DOCTYPE html>
<html lang="id" class="scroll-smooth" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Magistra - Sistem Informasi Manajemen Magang BPS Kota Surabaya</title>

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
        [x-cloak] { display: none !important; }
        html, body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
    </style>
</head>
<body x-data="{
          mobileMenu: false,
          activeTheme: (['biru', 'hijau', 'oranye'].includes(localStorage.getItem('sibook_theme')) ? localStorage.getItem('sibook_theme') : 'biru'),
          setTheme(val) {
              this.activeTheme = val;
              localStorage.setItem('sibook_theme', val);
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
                <span class="w-9 h-9 rounded-xl theme-bg text-white flex items-center justify-center font-bold text-sm transition-colors">
                    MG
                </span>
                <div class="leading-tight">
                    <span class="text-lg font-bold tracking-tight text-[#0F172A] block">Magistra</span>
                    <span class="text-xs text-slate-500 hidden sm:block">BPS Kota Surabaya</span>
                </div>
            </a>

            {{-- Navigasi Desktop --}}
            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-600">
                <a href="#kuota-magang" class="theme-hover-text transition">Kuota &amp; Syarat</a>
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
                    <a href="{{ route('login') }}"
                       class="hidden sm:inline-flex px-4 py-2 rounded-xl text-sm font-medium text-slate-700 theme-hover-soft transition">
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
            <a href="#kuota-magang" @click="mobileMenu = false" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 theme-hover-soft">
                Kuota &amp; Syarat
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

                    {{-- Kolom Teks --}}
                    <div class="lg:col-span-5">
                        <span class="inline-block px-3.5 py-1 rounded-full theme-soft text-xs font-semibold mb-5">
                            Program Magang Resmi BPS Kota Surabaya
                        </span>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-bold text-[#0F172A] tracking-tight leading-tight mb-5">
                            Pusat Eksplorasi Data &amp; <span class="theme-text">Talenta Statistik</span>
                        </h1>

                        <p class="text-base text-slate-600 max-w-xl leading-relaxed mb-7">
                            Portal magang terpadu Badan Pusat Statistik Kota Surabaya. Kelola pendaftaran berkas, presensi harian berbasis lokasi, dan logbook kegiatan dalam satu sistem yang rapi dan transparan.
                        </p>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center justify-center px-6 py-3.5 theme-btn-primary rounded-xl font-semibold text-sm">
                                    Masuk ke Dashboard
                                </a>
<<<<<<< HEAD
                                <a href="{{ route('pendaftar.login') }}" class="text-sm font-semibold text-gray-600 hover:text-blue-600 underline flex items-center gap-1 mt-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                                    Sudah mendaftar? Cek Status Pendaftaran
                                </a>
                            @endguest
                            <a href="#kuota-magang" 
                               class="inline-flex items-center justify-center gap-2 px-6 py-3.5 bg-zinc-100 text-zinc-800 border border-zinc-200/80 rounded-xl hover:bg-zinc-200/80 transition-all font-semibold text-xs text-center">
                                <svg class="w-4 h-4 text-zinc-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                <span>Eksplorasi Kuota Terbuka</span>
=======
                            @else
                                <a href="{{ route('pendaftar.register') }}"
                                   class="inline-flex items-center justify-center px-6 py-3.5 theme-btn-primary rounded-xl font-semibold text-sm">
                                    Ajukan Permohonan Magang
                                </a>
                            @endauth

                            <a href="#kuota-magang"
                               class="inline-flex items-center justify-center px-6 py-3.5 bg-white text-[#0F172A] border border-slate-300 rounded-xl hover:bg-[#F8FAFC] transition font-medium text-sm">
                                Lihat Kuota Terbuka
>>>>>>> 2474936418cf3ae2fbc180b11425a0b0879b6927
                            </a>
                        </div>

                        {{-- Ringkasan Singkat --}}
                        <div class="mt-9 pt-6 border-t border-slate-100 grid grid-cols-3 gap-4 max-w-md text-sm">
                            <div>
                                <span class="block font-bold text-[#0F172A]">Surabaya</span>
                                <span class="text-xs text-slate-500">Jawa Timur</span>
                            </div>
                            <div>
                                <span class="block font-bold text-[#0F172A]">WFO Luring</span>
                                <span class="text-xs text-slate-500">Jam Kerja Kantor</span>
                            </div>
                            <div>
                                <span class="block font-bold text-[#059669]">Transparan</span>
                                <span class="text-xs text-slate-500">Kuota Real-Time</span>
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
                                        <span class="text-xs text-slate-500 block">Kapasitas Total</span>
                                        <span class="font-bold text-[#0F172A]">{{ $requirementData['total_quota'] ?? 45 }} Slot</span>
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

        <!-- Requirement & Kuota Magang -->
        <section id="kuota-magang" class="py-16 sm:py-20 bg-[#F8FAFC]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                {{-- Header Section --}}
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 pb-5 border-b border-slate-200">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1.5">Informasi Kuota</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                            Persyaratan &amp; Alokasi Kuota Magang
                        </h2>
                    </div>
                    <p class="text-sm text-slate-600 max-w-md">
                        Ketersediaan slot diperbarui langsung dari data mahasiswa magang aktif BPS Kota Surabaya.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">

                    {{-- 1. Kartu Utama Total Slot & Status --}}
                    <div class="lg:col-span-2 bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 flex flex-col justify-between">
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

                                    <h3 class="text-xl sm:text-2xl font-bold tracking-tight mt-4 text-[#0F172A]">
                                        Total Ketersediaan Kuota
                                    </h3>
                                </div>

                                <div class="bg-[#F8FAFC] rounded-xl p-2.5 border border-slate-200 shrink-0" title="Badan Pusat Statistik Kota Surabaya">
                                    <x-logo-bps class="h-7 sm:h-8 w-auto object-contain" />
                                </div>
                            </div>

                            <div class="mt-7">
                                <p class="text-xs font-medium uppercase tracking-wider text-slate-500 mb-1">
                                    Sisa Kuota Tersedia
                                </p>
                                <div class="flex items-baseline gap-3 flex-wrap">
                                    <span class="text-5xl sm:text-6xl font-bold tracking-tight theme-text count-up-number tabular-nums"
                                          data-target="{{ $requirementData['total_remaining'] ?? 0 }}">
                                        {{ $requirementData['total_remaining'] ?? 0 }}
                                    </span>
                                    <span class="text-lg sm:text-xl text-slate-600">
                                        dari <strong class="text-[#0F172A]">{{ $requirementData['total_quota'] ?? 0 }}</strong> slot terbuka
                                    </span>
                                </div>

                                @if(!empty($requirementData['status_note']))
                                    <div class="mt-4 px-4 py-2.5 rounded-xl theme-soft border theme-border-soft text-sm leading-relaxed">
                                        {{ $requirementData['status_note'] }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-8 pt-5 border-t border-slate-100">
                            <div class="flex items-center justify-between text-sm text-slate-600 mb-2">
                                <span>Mahasiswa Magang Aktif: <strong class="text-[#0F172A]">{{ $requirementData['total_active'] ?? 0 }} orang</strong></span>
                                <span class="font-semibold theme-text">{{ $requirementData['total_percentage'] ?? 0 }}% terisi</span>
                            </div>
                            <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                                <div class="h-full rounded-full theme-bg transition-all duration-1000 ease-out progress-bar-animated"
                                     data-width="{{ $requirementData['total_percentage'] ?? 0 }}%"
                                     style="width: {{ $requirementData['total_percentage'] ?? 0 }}%"></div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Kartu Kriteria & Persyaratan --}}
                    <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200 flex flex-col justify-between">
                        <div>
                            <div class="pb-4 mb-5 border-b border-slate-100">
                                <h3 class="text-lg font-bold text-[#0F172A]">Persyaratan Umum</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Ketentuan pendaftaran peserta magang</p>
                            </div>

                            <ul class="space-y-3">
                                @forelse($requirementData['requirements'] ?? [] as $req)
                                    <li class="flex items-start gap-2.5 text-sm text-slate-700 leading-relaxed">
                                        <span class="w-1.5 h-1.5 rounded-full theme-bg mt-2 shrink-0"></span>
                                        <span>{{ $req }}</span>
                                    </li>
                                @empty
                                    <li class="text-sm text-slate-500">Belum ada kriteria yang ditentukan.</li>
                                @endforelse
                            </ul>
                        </div>

                        @if(!empty($requirementData['requirements_note']))
                            <div class="mt-6 pt-4 border-t border-slate-100">
                                <div class="text-xs text-slate-600 leading-relaxed bg-[#F8FAFC] p-3.5 rounded-xl border border-slate-200">
                                    <span class="text-[#0F172A] font-semibold block mb-0.5">Catatan Tambahan</span>
                                    {{ $requirementData['requirements_note'] }}
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- 3. Kartu Kelompok Jurusan --}}
                    @forelse($requirementData['groups'] ?? [] as $group)
                        @php
                            $grp = is_array($group) ? (object) $group : (is_object($group) ? $group : null);
                            if (!$grp) continue;

                            $quota = (int) ($grp->quota ?? 0);
                            $active = (int) ($grp->active ?? 0);
                            $rem = isset($grp->remaining) ? (int) $grp->remaining : max(0, $quota - $active);
                            $remPct = $quota > 0 ? round(($rem / $quota) * 100, 1) : 0;
                            $pct = isset($grp->percentage) ? (int) $grp->percentage : ($quota > 0 ? min(100, round(($active / $quota) * 100)) : 0);
                            $statusColor = $grp->status_color ?? ($rem <= 0 ? 'red' : ($remPct <= 30 ? 'yellow' : 'green'));

                            $badgeClass = match($statusColor) {
                                'red'    => 'bg-slate-200 text-[#0F172A]',
                                'yellow' => 'bg-[#F0F9FF] text-[#0284C7]',
                                default  => 'bg-[#ECFDF5] text-[#059669]',
                            };

                            $barClass = match($statusColor) {
                                'red'    => 'bg-[#0F172A]',
                                'yellow' => 'bg-[#0284C7]',
                                default  => 'bg-[#059669]',
                            };

                            $majors = is_array($grp->majors ?? null) ? $grp->majors : ($grp->majors ?? []);
                        @endphp
                        <div class="bg-white rounded-2xl p-6 border border-slate-200 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-3 mb-4">
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 block mb-0.5">
                                            {{ !empty($grp->is_catch_all) ? 'Kelompok Umum' : 'Rumpun Jurusan' }}
                                        </span>
                                        <h4 class="text-base font-bold text-[#0F172A] leading-snug">
                                            {{ $grp->name ?? 'Kelompok Jurusan' }}
                                        </h4>
                                    </div>

                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ $badgeClass }}">
                                        @if($rem <= 0)
                                            Penuh
                                        @elseif($remPct <= 30)
                                            Terbatas ({{ $rem }})
                                        @else
                                            Tersedia ({{ $rem }})
                                        @endif
                                    </span>
                                </div>

                                <div class="mt-3 flex items-baseline gap-2">
                                    <span class="text-3xl font-bold text-[#0F172A] count-up-number tabular-nums"
                                          data-target="{{ $rem }}">
                                        {{ $rem }}
                                    </span>
                                    <span class="text-sm text-slate-500">
                                        slot tersisa dari <strong class="text-[#0F172A]">{{ $quota }}</strong> kuota
                                    </span>
                                </div>

                                <div class="w-full bg-slate-100 h-2 rounded-full mt-3 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-1000 ease-out progress-bar-animated {{ $barClass }}"
                                         data-width="{{ $pct }}%"
                                         style="width: {{ $pct }}%"></div>
                                </div>

                                <div class="mt-5 pt-4 border-t border-slate-100">
                                    <p class="text-xs font-medium text-slate-500 mb-2">Program Studi Terkait:</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($majors as $major)
                                            @php
                                                $majorName = is_array($major) ? ($major['name'] ?? '') : ($major->name ?? (string) $major);
                                            @endphp
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#F8FAFC] text-slate-700 text-xs border border-slate-200">
                                                {{ $majorName }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-500">Mencakup seluruh jurusan lainnya.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <span>Aktif: {{ $active }} mahasiswa</span>
                                <span>{{ $pct }}% terisi</span>
                            </div>
                        </div>
                    @empty
                        <div class="lg:col-span-3 bg-white rounded-2xl p-8 border border-slate-200 text-center">
                            <p class="text-sm font-semibold text-slate-700">Alokasi kuota jurusan sedang disiapkan.</p>
                        </div>
                    @endforelse

                </div>

                <div class="mt-8 text-center text-xs text-slate-500">
                    Terakhir diperbarui:
                    <span class="font-medium text-slate-700">
                        @php
                            $lu = $requirementData['last_updated'] ?? null;
                            $formattedDate = $lu instanceof \Carbon\Carbon
                                ? $lu->translatedFormat('d F Y, H:i')
                                : (\Carbon\Carbon::parse($lu ?? now())->translatedFormat('d F Y, H:i'));
                        @endphp
                        {{ $formattedDate }} WIB
                    </span>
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

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach([
                        ['no' => '01', 'title' => 'Registrasi Akun', 'desc' => 'Buat akun pendaftar dan lengkapi profil identitas mahasiswa asal perguruan tinggi.'],
                        ['no' => '02', 'title' => 'Unggah Dokumen', 'desc' => 'Lengkapi berkas wajib: surat pengantar kampus, CV terbaru, dan transkrip nilai.'],
                        ['no' => '03', 'title' => 'Verifikasi Berkas', 'desc' => 'Tim BPS Kota Surabaya menelaah kelengkapan dokumen dan ketersediaan kuota.'],
                        ['no' => '04', 'title' => 'Aktif Magang', 'desc' => 'Setelah disetujui, akun otomatis aktif untuk akses presensi dan logbook harian.'],
                    ] as $step)
                        <div class="bg-[#F8FAFC] p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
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

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="p-6 sm:p-7 bg-white rounded-2xl border border-slate-200">
                        <span class="text-xs font-semibold theme-text block mb-2">Kehadiran</span>
                        <h3 class="text-lg font-bold text-[#0F172A] mb-2">Presensi Lokasi GPS</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Pencatatan jam masuk dan pulang terverifikasi titik koordinat lokasi kantor BPS Kota Surabaya.
                        </p>
                    </div>

                    <div class="p-6 sm:p-7 bg-white rounded-2xl border border-slate-200">
                        <span class="text-xs font-semibold text-[#059669] block mb-2">Aktivitas</span>
                        <h3 class="text-lg font-bold text-[#0F172A] mb-2">Logbook Digital</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Pencatatan kegiatan harian per tim kerja yang langsung terhubung dengan verifikasi pembimbing.
                        </p>
                    </div>

                    <div class="p-6 sm:p-7 bg-white rounded-2xl border border-slate-200">
                        <span class="text-xs font-semibold theme-text block mb-2">Administrasi</span>
                        <h3 class="text-lg font-bold text-[#0F172A] mb-2">Pengajuan Izin Daring</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Pengajuan izin sakit atau keperluan akademik secara daring dengan unggah dokumen pendukung.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer Minimalis -->
    <footer class="bg-white text-slate-600 py-10 border-t border-slate-200 text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <span class="text-base font-bold text-[#0F172A] block">Magistra</span>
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
