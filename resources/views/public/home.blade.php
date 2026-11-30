<!DOCTYPE html>
<html lang="id" class="scroll-smooth" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIBOOK - Sistem Informasi Buku Magang BPS Kota Surabaya</title>

    <!-- Typography: Figtree & Space Mono untuk estetika galeri seni & kuratorial -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:300,400,500,600,700,800|space-mono:400,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Figtree', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .font-mono-tag {
            font-family: 'Space Mono', ui-monospace, monospace;
        }
        .gallery-gradient-border {
            position: relative;
            background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.02));
        }
        .gallery-gradient-border::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1px;
            background: linear-gradient(135deg, rgba(255,255,255,0.2), rgba(255,255,255,0.05));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
        }

        /* ── Sistem 4 Warna Logo BPS (Oranye, Hijau, Biru, Noir) ── */
        :root, [data-theme="biru"] {
            --theme-primary: #0284C7; /* Biru BPS Resmi */
            --theme-primary-hover: #0369A1;
            --theme-primary-ring: rgba(2, 132, 199, 0.25);
            --theme-soft: #F0F9FF;
            --theme-border: #BAE6FD;
            --theme-text: #0369A1;
            --theme-gradient: linear-gradient(135deg, #38BDF8 0%, #0284C7 100%);
            --theme-glow: rgba(2, 132, 199, 0.2);
            --theme-dot: #0284C7;
        }

        [data-theme="oranye"] {
            --theme-primary: #EA580C; /* Oranye BPS Sensus Sosial & Pertumbuhan */
            --theme-primary-hover: #C2410C;
            --theme-primary-ring: rgba(234, 88, 12, 0.25);
            --theme-soft: #FFF7ED;
            --theme-border: #FED7AA;
            --theme-text: #C2410C;
            --theme-gradient: linear-gradient(135deg, #FB923C 0%, #EA580C 100%);
            --theme-glow: rgba(234, 88, 12, 0.2);
            --theme-dot: #EA580C;
        }

        [data-theme="hijau"] {
            --theme-primary: #16A34A; /* Hijau BPS Sensus Pertanian & Keberlanjutan */
            --theme-primary-hover: #15803D;
            --theme-primary-ring: rgba(22, 163, 74, 0.25);
            --theme-soft: #F0FDF4;
            --theme-border: #BBF7D0;
            --theme-text: #15803D;
            --theme-gradient: linear-gradient(135deg, #4ADE80 0%, #16A34A 100%);
            --theme-glow: rgba(22, 163, 74, 0.2);
            --theme-dot: #16A34A;
        }

        [data-theme="noir"] {
            --theme-primary: #09090B; /* Monokrom Galeri Seni NFT Asli */
            --theme-primary-hover: #27272A;
            --theme-primary-ring: rgba(9, 9, 11, 0.25);
            --theme-soft: #F4F4F5;
            --theme-border: #E4E4E7;
            --theme-text: #18181B;
            --theme-gradient: linear-gradient(135deg, #27272A 0%, #09090B 100%);
            --theme-glow: rgba(9, 9, 11, 0.2);
            --theme-dot: #09090B;
        }

        .theme-btn-primary {
            background-color: var(--theme-primary) !important;
            color: #ffffff !important;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .theme-btn-primary:hover {
            background-color: var(--theme-primary-hover) !important;
            box-shadow: 0 4px 14px var(--theme-primary-ring);
        }
        .theme-accent-text {
            color: var(--theme-primary) !important;
        }
        .theme-accent-soft {
            background-color: var(--theme-soft) !important;
            border-color: var(--theme-border) !important;
            color: var(--theme-text) !important;
        }
    </style>
</head>
<body x-data="{
    activeTheme: localStorage.getItem('sibook_theme') || 'biru',
    setTheme(val) {
        this.activeTheme = val;
        localStorage.setItem('sibook_theme', val);
        document.documentElement.setAttribute('data-theme', val);
    }
}" 
x-init="setTheme(activeTheme)"
class="bg-[#FAFAFA] text-[#09090B] flex flex-col min-h-screen antialiased selection:bg-zinc-900 selection:text-white">

    <!-- Top Navigation (Gallery Header) -->
    <header class="bg-white/80 backdrop-blur-md border-b border-zinc-200/80 sticky top-0 z-50 transition-all">
        <div class="max-w-7xl mx-auto px-6 sm:px-8 py-3.5 flex justify-between items-center gap-4">
            {{-- Brand Logo & Curator Desk --}}
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                <div class="w-9 h-9 rounded-xl theme-btn-primary text-white flex items-center justify-center font-bold text-sm tracking-tighter shadow-sm group-hover:scale-105 transition-all">
                    SB
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-extrabold tracking-tight text-zinc-950">SIBOOK</span>
                        <span class="text-[10px] font-mono-tag px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 border border-zinc-200/80 font-bold">V5.0</span>
                    </div>
                    <p class="text-[10px] font-mono-tag text-zinc-400 uppercase tracking-widest leading-none">BPS Kota Surabaya</p>
                </div>
            </a>

            {{-- Nav Links --}}
            <div class="hidden md:flex items-center gap-8 text-xs font-medium text-zinc-500">
                <a href="#kuota-magang" class="hover:text-zinc-950 transition-colors">Koleksi Kuota</a>
                <a href="#alur" class="hover:text-zinc-950 transition-colors">Alur Kurasi</a>
                <a href="#fitur" class="hover:text-zinc-950 transition-colors">Fitur Studio</a>
            </div>

            {{-- Controls: 4-Color BPS Theme Selector + Auth Actions --}}
            <div class="flex items-center gap-3 sm:gap-4">
                
                {{-- 🎨 BPS 4-Color Theme Selector Pill in Header --}}
                <div class="inline-flex items-center gap-1.5 p-1 rounded-full bg-zinc-100/90 border border-zinc-200 text-xs font-mono-tag shadow-2xs">
                    <span class="text-[10px] text-zinc-400 font-bold px-1.5 hidden xl:inline">WARNA BPS:</span>
                    
                    {{-- 1. Oranye BPS --}}
                    <button type="button" 
                            @click="setTheme('oranye')" 
                            :class="activeTheme === 'oranye' ? 'ring-2 ring-orange-500 ring-offset-1 scale-110 shadow-xs' : 'opacity-60 hover:opacity-100'"
                            class="w-4.5 h-4.5 rounded-full bg-orange-600 transition-all cursor-pointer" 
                            title="Warna Oranye BPS (Sensus Sosial & Dinamisme)">
                    </button>
                    
                    {{-- 2. Hijau BPS --}}
                    <button type="button" 
                            @click="setTheme('hijau')" 
                            :class="activeTheme === 'hijau' ? 'ring-2 ring-emerald-500 ring-offset-1 scale-110 shadow-xs' : 'opacity-60 hover:opacity-100'"
                            class="w-4.5 h-4.5 rounded-full bg-emerald-600 transition-all cursor-pointer" 
                            title="Warna Hijau BPS (Sensus Pertanian & Pertumbuhan)">
                    </button>
                    
                    {{-- 3. Biru BPS --}}
                    <button type="button" 
                            @click="setTheme('biru')" 
                            :class="activeTheme === 'biru' ? 'ring-2 ring-sky-500 ring-offset-1 scale-110 shadow-xs' : 'opacity-60 hover:opacity-100'"
                            class="w-4.5 h-4.5 rounded-full bg-sky-600 transition-all cursor-pointer" 
                            title="Warna Biru BPS (Statistik Resmi & Presisi Data)">
                    </button>
                    
                    {{-- 4. Noir / Netral Galeri --}}
                    <button type="button" 
                            @click="setTheme('noir')" 
                            :class="activeTheme === 'noir' ? 'ring-2 ring-zinc-950 ring-offset-1 scale-110 shadow-xs' : 'opacity-60 hover:opacity-100'"
                            class="w-4.5 h-4.5 rounded-full bg-zinc-950 transition-all cursor-pointer" 
                            title="Warna Noir Klasik (Monokrom Galeri Seni NFT)">
                    </button>
                </div>

                {{-- Auth Call-to-Action --}}
                <nav class="flex items-center gap-2.5">
                    @auth
                        <a href="{{ route('dashboard') }}" 
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl theme-btn-primary text-white text-xs font-medium shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                            <span>Masuk Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" 
                           class="px-3.5 py-2 text-zinc-600 hover:text-zinc-950 font-medium text-xs transition-colors">
                            Login
                        </a>
                        <a href="{{ route('pendaftar.register') }}" 
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl theme-btn-primary text-white text-xs font-medium shadow-sm hover:shadow">
                            <span>Ajukan Magang</span>
                            <svg class="w-3.5 h-3.5 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <!-- Hero Section (Manifesto & Exhibition Intro) -->
        <section class="relative bg-white border-b border-zinc-200/80 overflow-hidden py-20 lg:py-28">
            {{-- Subtle Background Canvas Texture --}}
            <div class="absolute inset-0 bg-[radial-gradient(#e5e7eb_1px,transparent_1px)] [background-size:24px_24px] opacity-40 pointer-events-none"></div>
            
            <div class="max-w-7xl mx-auto px-6 sm:px-8 relative z-10">
                <div class="grid lg:grid-cols-12 gap-12 lg:gap-8 items-center">
                    
                    {{-- Text Column --}}
                    <div class="lg:col-span-7">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full theme-accent-soft text-xs font-mono-tag mb-6 border transition-all">
                            <span class="w-2 h-2 rounded-full animate-pulse" style="background-color: var(--theme-primary);"></span>
                            <span>OFFICIAL CURATED INTERNSHIP PROGRAM</span>
                        </div>

                        <h2 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-zinc-950 tracking-tight leading-[1.08] mb-6">
                            Pusat Eksplorasi Data &amp; <span class="underline decoration-2 underline-offset-8 transition-colors" style="text-decoration-color: var(--theme-primary);">Talenta Statistik</span>
                        </h2>

                        <p class="text-base sm:text-lg text-zinc-500 max-w-xl leading-relaxed mb-8">
                            Program magang terpadu Badan Pusat Statistik Kota Surabaya. Kelola administrasi berkas, presensi berbasis lokasi, dan logbook karya dalam satu kanvas digital yang presisi dan transparan.
                        </p>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            @guest
                                <a href="{{ route('pendaftar.register') }}" 
                                   class="inline-flex items-center justify-center gap-2 px-6 py-3.5 theme-btn-primary text-white rounded-xl transition-all font-semibold text-xs tracking-wide shadow-md hover:shadow-lg">
                                    <span>Ajukan Permohonan Sekarang</span>
                                    <span class="font-mono-tag text-[11px] text-white/80">[PASS #MINT]</span>
                                </a>
                                <a href="{{ route('pendaftar.login') }}" class="text-sm font-semibold text-gray-600 hover:text-blue-600 underline flex items-center gap-1 mt-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                                    Sudah mendaftar? Cek Status Pendaftaran
                                </a>
                            @endguest
                            <a href="#kuota-magang" 
                               class="inline-flex items-center justify-center gap-2 px-6 py-3.5 bg-zinc-100 text-zinc-800 border border-zinc-200/80 rounded-xl hover:bg-zinc-200/80 transition-all font-semibold text-xs text-center">
                                <svg class="w-4 h-4 text-zinc-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                <span>Eksplorasi Kuota Terbuka</span>
                            </a>
                        </div>

                        {{-- Metadata Metrics Tag --}}
                        <div class="mt-10 pt-6 border-t border-zinc-100 flex items-center gap-8 text-xs font-mono-tag text-zinc-400">
                            <div>
                                <span class="block text-zinc-950 font-bold text-sm">SURABAYA</span>
                                <span>PROV. JATIM</span>
                            </div>
                            <div class="h-6 w-px bg-zinc-200"></div>
                            <div>
                                <span class="block text-zinc-950 font-bold text-sm">WFO LURING</span>
                                <span>JAM KERJA KANTOR</span>
                            </div>
                            <div class="h-6 w-px bg-zinc-200"></div>
                            <div>
                                <span class="block font-bold text-sm theme-accent-text">TRANSPARAN</span>
                                <span>KUOTA REAL-TIME</span>
                            </div>
                        </div>
                    </div>

                    {{-- Visual Exhibition Placard Column with Curated Artwork --}}
                    <div class="lg:col-span-5 relative">
                        <div class="relative bg-zinc-950 rounded-3xl p-3 border border-zinc-800 shadow-2xl overflow-hidden group">
                            {{-- Image Container (Artwork Canvas) --}}
                            <div class="relative h-72 sm:h-80 w-full rounded-2xl overflow-hidden bg-zinc-900">
                                <img src="{{ asset('images/hero-image.jpeg') }}" 
                                     alt="Mahasiswa Magang BPS Kota Surabaya" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 filter brightness-95 contrast-105">
                                <div class="absolute inset-0 bg-gradient-to-t from-zinc-950 via-zinc-950/20 to-transparent"></div>
                                <div class="absolute top-3 left-3 bg-zinc-950/80 backdrop-blur-md px-3 py-1 rounded-full border border-zinc-700/60 text-[10px] font-mono-tag text-zinc-300">
                                    // EXHIBITION PIECE #3578
                                </div>
                                <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-md rounded-xl p-1.5 shadow-sm">
                                    <x-logo-bps class="h-5 w-auto object-contain" />
                                </div>
                            </div>

                            {{-- Curatorial Placard Info --}}
                            <div class="p-5 font-mono-tag space-y-3">
                                <div class="flex items-center justify-between pb-3 border-b border-zinc-800/80">
                                    <div>
                                        <p class="text-[10px] uppercase tracking-wider text-zinc-400">EDITION {{ date('Y') }}</p>
                                        <h3 class="text-xs font-bold text-zinc-100">BPS Surabaya Internship Program</h3>
                                    </div>
                                    <span class="text-[10px] font-bold text-emerald-400 flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-950/60 border border-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                        LIVE ON-CHAIN
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="p-2.5 rounded-xl bg-zinc-900/80 border border-zinc-800">
                                        <span class="text-[10px] text-zinc-400 block mb-0.5">KAPASITAS TOTAL</span>
                                        <span class="font-bold text-zinc-100">{{ $requirementData['total_quota'] ?? 45 }} SLOT</span>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-zinc-900/80 border border-zinc-800">
                                        <span class="text-[10px] text-zinc-400 block mb-0.5">MAHASISWA AKTIF</span>
                                        <span class="font-bold text-indigo-300">{{ $requirementData['total_active'] ?? 0 }} MAHASISWA</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Requirement & Kuota Magang (Curated Collections Grid) -->
        <section id="kuota-magang" class="py-24 bg-[#FAFAFA] relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-6 sm:px-8 relative z-10">
                
                {{-- Section Header --}}
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-16 pb-6 border-b border-zinc-200">
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-mono-tag text-zinc-400 uppercase tracking-widest mb-2">
                            <span>// COLLECTION OVERVIEW</span>
                        </div>
                        <h3 class="text-3xl lg:text-4xl font-extrabold text-zinc-950 tracking-tight">
                            Persyaratan &amp; <span class="text-zinc-500 font-light">Alokasi Kuota</span> Magang
                        </h3>
                    </div>
                    <p class="text-xs text-zinc-500 font-mono-tag max-w-sm">
                        Ketersediaan slot diperbarui secara dinamis langsung dari basis data mahasiswa aktif BPS Kota Surabaya.
                    </p>
                </div>

                {{-- Bento Layout: Museum Placard Style --}}
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">

                    {{-- ── 1. Kartu Utama: Total Slot & Status (Hero Placard - 2 Col) ── --}}
                    <div class="lg:col-span-2 bg-zinc-950 text-white rounded-3xl p-8 sm:p-10 relative overflow-hidden shadow-2xl flex flex-col justify-between border border-zinc-800 group">
                        {{-- Ambient Art Lighting (Dynamic Glow with Theme) --}}
                        <div class="absolute -right-20 -bottom-20 w-80 h-80 rounded-full blur-3xl pointer-events-none transition-all duration-700"
                             style="background: var(--theme-gradient); opacity: 0.18;"></div>

                        <div>
                            {{-- Header Kartu: Status Badge & Logo BPS --}}
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    @if(($requirementData['status'] ?? 'soon') === 'open')
                                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-950/80 border border-emerald-500/30 text-emerald-300 text-xs font-mono-tag shadow-xs">
                                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                            <span>STATUS: DI BUKA</span>
                                        </div>
                                    @elseif(($requirementData['status'] ?? 'soon') === 'soon')
                                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-950/80 border border-amber-500/30 text-amber-300 text-xs font-mono-tag shadow-xs">
                                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                            <span>STATUS: SEGERA DIBUKA</span>
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-950/80 border border-rose-500/30 text-rose-300 text-xs font-mono-tag shadow-xs">
                                            <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                                            <span>STATUS: DITUTUP</span>
                                        </div>
                                    @endif

                                    <h4 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-4 text-zinc-100">
                                        Total Ketersediaan Kuota
                                    </h4>
                                </div>

                                {{-- Logo BPS Placard Frame --}}
                                <div class="bg-white rounded-2xl p-2.5 sm:p-3 shadow-md shrink-0 flex items-center justify-center border border-zinc-200"
                                     title="Badan Pusat Statistik Kota Surabaya">
                                    <x-logo-bps class="h-8 sm:h-9 w-auto object-contain" />
                                </div>
                            </div>

                            {{-- Highlight Angka Sisa Slot ("43 dari 45 slot") --}}
                            <div class="mt-8">
                                <p class="text-xs uppercase tracking-widest text-zinc-400 font-mono-tag mb-1">
                                    AVAILABLE SLOTS / TOTAL QUOTA
                                </p>
                                <div class="flex items-baseline gap-3 flex-wrap">
                                    <span class="text-6xl sm:text-7xl font-extrabold tracking-tight text-white count-up-number font-mono-tag"
                                          data-target="{{ $requirementData['total_remaining'] ?? 0 }}">
                                        0
                                    </span>
                                    <span class="text-xl sm:text-2xl text-zinc-400 font-light">
                                        dari <strong class="text-white font-mono-tag">{{ $requirementData['total_quota'] ?? 0 }}</strong> slot terbuka
                                    </span>
                                </div>

                                {{-- Status Note --}}
                                @if(!empty($requirementData['status_note']))
                                    <div class="mt-4 inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-zinc-900/90 border border-zinc-800 text-xs text-zinc-300 font-mono-tag leading-relaxed">
                                        <svg class="w-3.5 h-3.5 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>{{ $requirementData['status_note'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Progress Bar Total Slot --}}
                        <div class="mt-8 pt-6 border-t border-zinc-800">
                            <div class="flex items-center justify-between text-xs font-mono-tag text-zinc-400 mb-2.5">
                                <span>Mahasiswa Magang Aktif: <strong class="text-white font-bold">{{ $requirementData['total_active'] ?? 0 }} orang</strong></span>
                                <span>{{ $requirementData['total_percentage'] ?? 0 }}% terisi</span>
                            </div>
                            <div class="w-full bg-zinc-800 h-2.5 rounded-full overflow-hidden p-0.5">
                                <div class="h-full rounded-full transition-all duration-1000 ease-out progress-bar-animated"
                                     data-width="{{ $requirementData['total_percentage'] ?? 0 }}%"
                                     style="width: 0%; background-color: var(--theme-primary);"></div>
                            </div>
                        </div>
                    </div>

                    {{-- ── 2. Kartu Persyaratan: Criteria Placard (1 Col) ── --}}
                    <div class="bg-white rounded-3xl p-8 border border-zinc-200/80 shadow-sm flex flex-col justify-between hover:border-zinc-300 transition-all duration-300">
                        <div>
                            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-zinc-100">
                                <div class="w-9 h-9 rounded-xl theme-btn-primary text-white flex items-center justify-center font-mono-tag text-xs font-bold shrink-0">
                                    01
                                </div>
                                <div>
                                    <h4 class="text-base font-extrabold text-zinc-950 tracking-tight">Kriteria Kurasi</h4>
                                    <p class="text-[11px] font-mono-tag text-zinc-400 uppercase">Admission Criteria</p>
                                </div>
                            </div>

                            {{-- Checklist Items --}}
                            <ul class="space-y-3.5">
                                @forelse($requirementData['requirements'] ?? [] as $req)
                                    <li class="flex items-start gap-2.5 text-xs text-zinc-700 leading-relaxed">
                                        <span class="w-1.5 h-1.5 rounded-full mt-1.5 shrink-0" style="background-color: var(--theme-primary);"></span>
                                        <span>{{ $req }}</span>
                                    </li>
                                @empty
                                    <li class="text-xs text-zinc-400 italic">Belum ada kriteria yang ditentukan.</li>
                                @endforelse
                            </ul>
                        </div>

                        {{-- Catatan Persyaratan Tambahan --}}
                        @if(!empty($requirementData['requirements_note']))
                            <div class="mt-6 pt-4 border-t border-zinc-100">
                                <div class="text-[11px] text-zinc-500 leading-relaxed bg-zinc-50 p-3.5 rounded-2xl border border-zinc-200/60 font-mono-tag">
                                    <span class="text-zinc-900 font-bold block mb-0.5">// CATATAN KURATOR</span>
                                    {{ $requirementData['requirements_note'] }}
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- ── 3. Kartu Kelompok Jurusan (Curated Collection Cards) ── --}}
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
                                'red'    => 'bg-rose-50 text-rose-700 border-rose-200',
                                'yellow' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };

                            $barClass = match($statusColor) {
                                'red'    => 'bg-rose-500',
                                'yellow' => 'bg-amber-500',
                                default  => 'theme-btn-primary',
                            };

                            $majors = is_array($grp->majors ?? null) ? $grp->majors : ($grp->majors ?? []);
                        @endphp
                        <div class="bg-white rounded-3xl p-7 border border-zinc-200/80 shadow-sm flex flex-col justify-between hover:border-zinc-400 hover:shadow-lg transition-all duration-300">
                            <div>
                                {{-- Header Kelompok --}}
                                <div class="flex items-start justify-between gap-3 mb-4">
                                    <div>
                                        <span class="text-[10px] font-mono-tag uppercase tracking-widest text-zinc-400 block mb-1">
                                            {{ !empty($grp->is_catch_all) ? '// GENERAL BATCH' : '// CURATED STREAM' }}
                                        </span>
                                        <h4 class="text-lg font-extrabold text-zinc-950 tracking-tight leading-snug">
                                            {{ $grp->name ?? 'Kelompok Jurusan' }}
                                        </h4>
                                    </div>

                                    {{-- Badge Kuota --}}
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-mono-tag font-bold border shrink-0 {{ $badgeClass }}">
                                        @if($rem <= 0)
                                            PENUH
                                        @elseif($remPct <= 30)
                                            TERBATAS ({{ $rem }})
                                        @else
                                            TERSEDIA ({{ $rem }})
                                        @endif
                                    </span>
                                </div>

                                {{-- Angka Sisa Kuota Besar --}}
                                <div class="mt-4 flex items-baseline gap-2">
                                    <span class="text-4xl font-extrabold text-zinc-950 count-up-number font-mono-tag"
                                          data-target="{{ $rem }}">
                                        0
                                    </span>
                                    <span class="text-xs text-zinc-500 font-medium">
                                        slot tersisa dari <strong class="text-zinc-900 font-mono-tag">{{ $quota }}</strong> kuota
                                    </span>
                                </div>

                                {{-- Progress Bar --}}
                                <div class="w-full bg-zinc-100 h-2 rounded-full mt-3 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-1000 ease-out progress-bar-animated {{ $barClass }}"
                                         data-width="{{ $pct }}%"
                                         style="width: 0%"></div>
                                </div>

                                {{-- Deretan Titik Slot (Slot Dots Visualization) --}}
                                <div class="flex items-center gap-1 mt-3 flex-wrap">
                                    @php
                                        $displayDots = min(20, $quota);
                                        $activeDots = $quota > 0 ? round(($active / $quota) * $displayDots) : 0;
                                    @endphp
                                    @for($i = 0; $i < $displayDots; $i++)
                                        <span class="w-1.5 h-1.5 rounded-full {{ $i < $activeDots ? 'bg-zinc-300' : 'theme-accent-bg' }}"
                                              title="{{ $i < $activeDots ? 'Terisi' : 'Tersedia' }}"></span>
                                    @endfor
                                    @if($quota > 20)
                                        <span class="text-[9px] text-zinc-400 font-mono-tag">+{{ $quota - 20 }}</span>
                                    @endif
                                </div>

                                {{-- Chip Jurusan yang Tercakup --}}
                                <div class="mt-6 pt-4 border-t border-zinc-100">
                                    <p class="text-[10px] font-mono-tag uppercase tracking-wider text-zinc-400 mb-2.5">Scope Jurusan / Program Studi:</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($majors as $major)
                                            @php
                                                $majorName = is_array($major) ? ($major['name'] ?? '') : ($major->name ?? (string) $major);
                                            @endphp
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-zinc-50 text-zinc-800 text-[11px] font-mono-tag border border-zinc-200/80">
                                                {{ $majorName }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-zinc-400 italic">Mencakup seluruh jurusan lainnya.</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            {{-- Footer Kartu --}}
                            <div class="mt-6 pt-3.5 border-t border-zinc-100 flex items-center justify-between text-xs font-mono-tag text-zinc-400">
                                <span>AKTIF: {{ $active }} MAHASISWA</span>
                                <span>{{ $pct }}% TERISI</span>
                            </div>
                        </div>
                    @empty
                        <div class="lg:col-span-3 bg-white rounded-3xl p-10 border border-zinc-200 text-center shadow-xs">
                            <p class="text-sm font-bold text-zinc-800 font-mono-tag">ALOKASI KUOTA JURUSAN SEDANG DISIAPKAN</p>
                        </div>
                    @endforelse

                </div>

                {{-- Timestamp Terakhir Diperbarui --}}
                <div class="mt-12 text-center text-xs text-zinc-400 font-mono-tag">
                    LEDGER TIMESTAMP:
                    <span class="font-semibold text-zinc-700">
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

        <!-- Alur Pendaftaran (Curatorial Intake Stages) -->
        <section id="alur" class="py-24 bg-white border-t border-zinc-200/80">
            <div class="max-w-7xl mx-auto px-6 sm:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-16 pb-6 border-b border-zinc-200">
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-mono-tag text-zinc-400 uppercase tracking-widest mb-2">
                            <span>// INTAKE PROTOCOL</span>
                        </div>
                        <h3 class="text-3xl font-extrabold text-zinc-950 tracking-tight">Alur Pengajuan &amp; Kurasi</h3>
                    </div>
                    <p class="text-xs text-zinc-500 font-mono-tag max-w-sm">
                        Empat tahapan terstruktur dari registrasi hingga penetapan resmi mahasiswa magang aktif.
                    </p>
                </div>

                <div class="grid md:grid-cols-4 gap-6">
                    <!-- Step 1 -->
                    <div class="bg-zinc-50/70 p-7 rounded-3xl border border-zinc-200/80 hover:border-zinc-400 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-10 h-10 rounded-xl theme-btn-primary text-white flex items-center justify-center font-mono-tag text-sm font-bold mb-5 shadow-xs">
                                01
                            </div>
                            <h4 class="text-base font-bold text-zinc-950 mb-2">Registrasi Akun</h4>
                            <p class="text-xs text-zinc-500 leading-relaxed">Buat identitas akun pendaftar dan verifikasi email resmi kampus Anda.</p>
                        </div>
                        <div class="mt-6 pt-3 border-t border-zinc-200/60 font-mono-tag text-[10px] text-zinc-400 uppercase">STAGE: IDENTIFIER</div>
                    </div>
                    <!-- Step 2 -->
                    <div class="bg-zinc-50/70 p-7 rounded-3xl border border-zinc-200/80 hover:border-zinc-400 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-10 h-10 rounded-xl theme-btn-primary text-white flex items-center justify-center font-mono-tag text-sm font-bold mb-5 shadow-xs">
                                02
                            </div>
                            <h4 class="text-base font-bold text-zinc-950 mb-2">Upload Dokumen</h4>
                            <p class="text-xs text-zinc-500 leading-relaxed">Unggah berkas terkurasi: Surat izin kampus, CV mutakhir, dan transkrip nilai akademik.</p>
                        </div>
                        <div class="mt-6 pt-3 border-t border-zinc-200/60 font-mono-tag text-[10px] text-zinc-400 uppercase">STAGE: SUBMISSION</div>
                    </div>
                    <!-- Step 3 -->
                    <div class="bg-zinc-50/70 p-7 rounded-3xl border border-zinc-200/80 hover:border-zinc-400 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-10 h-10 rounded-xl theme-btn-primary text-white flex items-center justify-center font-mono-tag text-sm font-bold mb-5 shadow-xs">
                                03
                            </div>
                            <h4 class="text-base font-bold text-zinc-950 mb-2">Kurasi Berkas</h4>
                            <p class="text-xs text-zinc-500 leading-relaxed">Admin BPS menelaah kesesuaian alokasi jurusan dan kelayakan dokumen pengajuan.</p>
                        </div>
                        <div class="mt-6 pt-3 border-t border-zinc-200/60 font-mono-tag text-[10px] text-zinc-400 uppercase">STAGE: CURATION</div>
                    </div>
                    <!-- Step 4 -->
                    <div class="bg-zinc-50/70 p-7 rounded-3xl border border-zinc-200/80 hover:border-zinc-400 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-10 h-10 rounded-xl theme-btn-primary text-white flex items-center justify-center font-mono-tag text-sm font-bold mb-5 shadow-xs">
                                04
                            </div>
                            <h4 class="text-base font-bold text-zinc-950 mb-2">Whitelist &amp; Masuk</h4>
                            <p class="text-xs text-zinc-500 leading-relaxed">Persetujuan akhir membuka akses penuh akun sebagai Mahasiswa Magang di Artist Studio.</p>
                        </div>
                        <div class="mt-6 pt-3 border-t border-zinc-200/60 font-mono-tag text-[10px] text-zinc-400 uppercase">STAGE: ADMISSION</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Fitur Studio Section -->
        <section id="fitur" class="py-24 bg-[#FAFAFA] border-t border-zinc-200/80">
            <div class="max-w-7xl mx-auto px-6 sm:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-16 pb-6 border-b border-zinc-200">
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-mono-tag text-zinc-400 uppercase tracking-widest mb-2">
                            <span>// STUDIO TOOLS</span>
                        </div>
                        <h3 class="text-3xl font-extrabold text-zinc-950 tracking-tight">Fasilitas Mahasiswa Magang</h3>
                    </div>
                    <p class="text-xs text-zinc-500 font-mono-tag max-w-sm">
                        Instrumen digital mandiri untuk pencatatan kehadiran, karya harian, dan izin operasional.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-8">
                    <!-- Fitur 1 -->
                    <div class="p-8 bg-white rounded-3xl border border-zinc-200/80 shadow-sm hover:border-zinc-400 transition-all">
                        <div class="w-12 h-12 theme-btn-primary text-white rounded-2xl flex items-center justify-center mb-6 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </div>
                        <h4 class="text-lg font-bold text-zinc-950 mb-2">Presensi Geolocation</h4>
                        <p class="text-zinc-500 leading-relaxed text-xs">Pencatatan jam masuk dan pulang terverifikasi titik koordinat GPS kantor BPS Kota Surabaya (radius 1 km).</p>
                    </div>
                    <!-- Fitur 2 -->
                    <div class="p-8 bg-white rounded-3xl border border-zinc-200/80 shadow-sm hover:border-zinc-400 transition-all">
                        <div class="w-12 h-12 theme-btn-primary text-white rounded-2xl flex items-center justify-center mb-6 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        <h4 class="text-lg font-bold text-zinc-950 mb-2">Logbook Karya Digital</h4>
                        <p class="text-zinc-500 leading-relaxed text-xs">Arsip catatan aktivitas dan kontribusi tugas harian yang terkoneksi langsung dengan verifikasi pembimbing BPS.</p>
                    </div>
                    <!-- Fitur 3 -->
                    <div class="p-8 bg-white rounded-3xl border border-zinc-200/80 shadow-sm hover:border-zinc-400 transition-all">
                        <div class="w-12 h-12 theme-btn-primary text-white rounded-2xl flex items-center justify-center mb-6 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                        <h4 class="text-lg font-bold text-zinc-950 mb-2">Absence Pass (Perizinan)</h4>
                        <p class="text-zinc-500 leading-relaxed text-xs">Pengajuan izin daring yang akuntabel dengan pengunggahan dokumen bukti resmi secara cepat dan tercatat rapi.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer (Minimalist Exhibition Colophon) -->
    <footer class="bg-zinc-950 text-zinc-400 py-16 border-t border-zinc-800 font-mono-tag text-xs">
        <div class="max-w-7xl mx-auto px-6 sm:px-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 theme-btn-primary text-white rounded-lg flex items-center justify-center font-bold text-xs">
                    SB
                </div>
                <div>
                    <span class="text-white font-bold tracking-tight block">SIBOOK-V5</span>
                    <span class="text-[10px] text-zinc-500">Badan Pusat Statistik Kota Surabaya</span>
                </div>
            </div>

            <p class="text-zinc-500 text-[11px] leading-relaxed">
                &copy; {{ date('Y') }} BPS Kota Surabaya. Sistem Informasi Buku Magang.<br>
                All rights reserved. Digital Provenance Edition.
            </p>

            <div class="flex gap-6 text-[11px]">
                <a href="https://surabayakota.bps.go.id" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors">PORTAL BPS</a>
                <a href="https://sps.bps.go.id" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors">SPS LAYANAN</a>
                <a href="mailto:bps3578@bps.go.id" class="hover:text-white transition-colors">KONTAK</a>
            </div>
        </div>
    </footer>

    {{-- Floating Quick BPS Color Palette Switcher Dock (Selalu mudah diakses di HP & Desktop) --}}
    <div class="fixed bottom-5 right-5 z-40 bg-white/95 backdrop-blur-md p-1.5 sm:p-2 rounded-2xl border border-zinc-200/90 shadow-xl flex items-center gap-1.5 sm:gap-2 font-mono-tag text-xs transition-all">
        <div class="flex items-center gap-1.5 px-2 py-1 text-[11px] text-zinc-500 font-bold uppercase hidden sm:flex">
            <span>🎨</span>
            <span>Palet BPS:</span>
        </div>
        
        {{-- Button 1: Oranye --}}
        <button type="button" 
                @click="setTheme('oranye')"
                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-[11px] font-semibold transition cursor-pointer"
                :class="activeTheme === 'oranye' ? 'bg-orange-50 text-orange-800 border border-orange-300 font-bold shadow-xs' : 'text-zinc-600 hover:bg-zinc-100'">
            <span class="w-3 h-3 rounded-full bg-orange-600 shadow-2xs"></span>
            <span>Oranye</span>
        </button>

        {{-- Button 2: Hijau --}}
        <button type="button" 
                @click="setTheme('hijau')"
                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-[11px] font-semibold transition cursor-pointer"
                :class="activeTheme === 'hijau' ? 'bg-emerald-50 text-emerald-800 border border-emerald-300 font-bold shadow-xs' : 'text-zinc-600 hover:bg-zinc-100'">
            <span class="w-3 h-3 rounded-full bg-emerald-600 shadow-2xs"></span>
            <span>Hijau</span>
        </button>

        {{-- Button 3: Biru --}}
        <button type="button" 
                @click="setTheme('biru')"
                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-[11px] font-semibold transition cursor-pointer"
                :class="activeTheme === 'biru' ? 'bg-sky-50 text-sky-800 border border-sky-300 font-bold shadow-xs' : 'text-zinc-600 hover:bg-zinc-100'">
            <span class="w-3 h-3 rounded-full bg-sky-600 shadow-2xs"></span>
            <span>Biru</span>
        </button>

        {{-- Button 4: Noir --}}
        <button type="button" 
                @click="setTheme('noir')"
                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-[11px] font-semibold transition cursor-pointer"
                :class="activeTheme === 'noir' ? 'bg-zinc-100 text-zinc-950 border border-zinc-300 font-bold shadow-xs' : 'text-zinc-600 hover:bg-zinc-100'">
            <span class="w-3 h-3 rounded-full bg-zinc-950 shadow-2xs"></span>
            <span>Noir</span>
        </button>
    </div>

    {{-- Script Animasi Count-Up & Progress Bar (IntersectionObserver) --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // 1. Observer untuk Progress Bars
            const progressBars = document.querySelectorAll('.progress-bar-animated');
            if (progressBars.length > 0) {
                const progressObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const bar = entry.target;
                            const targetWidth = bar.getAttribute('data-width') || '0%';
                            bar.style.width = targetWidth;
                            observer.unobserve(bar);
                        }
                    });
                }, { threshold: 0.2 });

                progressBars.forEach(bar => progressObserver.observe(bar));
            }

            // 2. Observer untuk Count-up Numbers
            const countElements = document.querySelectorAll('.count-up-number');
            if (countElements.length > 0) {
                const countObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const el = entry.target;
                            const target = parseInt(el.getAttribute('data-target'), 10) || 0;
                            observer.unobserve(el);

                            if (prefersReducedMotion || target === 0) {
                                el.textContent = target;
                                return;
                            }

                            const duration = 1200;
                            const start = 0;
                            const startTime = performance.now();

                            function easeOutQuart(x) {
                                return 1 - Math.pow(1 - x, 4);
                            }

                            function updateCount(currentTime) {
                                const elapsed = currentTime - startTime;
                                const progress = Math.min(elapsed / duration, 1);
                                const current = Math.floor(easeOutQuart(progress) * (target - start) + start);
                                el.textContent = current;

                                if (progress < 1) {
                                    requestAnimationFrame(updateCount);
                                } else {
                                    el.textContent = target;
                                }
                            }

                            requestAnimationFrame(updateCount);
                        }
                    });
                }, { threshold: 0.3 });

                countElements.forEach(el => countObserver.observe(el));
            }
        });
    </script>
</body>
</html>
