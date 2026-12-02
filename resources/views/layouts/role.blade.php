<!DOCTYPE html>
<html lang="id" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'Magistra') }}</title>

    <!-- Tipografi Poppins: Jelas, Modern, & Mudah Dibaca -->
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
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased"
      x-data="{
          sidebarOpen: false,
          userDropdown: false,
          activeTheme: (['biru', 'hijau', 'oranye'].includes(localStorage.getItem('sibook_theme')) ? localStorage.getItem('sibook_theme') : 'biru'),
          setTheme(val) {
              this.activeTheme = val;
              localStorage.setItem('sibook_theme', val);
              document.documentElement.setAttribute('data-theme', val);
              window.dispatchEvent(new CustomEvent('bps-theme-changed', { detail: { theme: val } }));
          }
      }"
      x-init="setTheme(activeTheme)"
      @keydown.escape.window="sidebarOpen = false; userDropdown = false">

    @php
        $user = auth()->user();
        $name = $user->name ?? 'Pengguna';
        $words = preg_split('/\s+/', trim($name));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= strtoupper(mb_substr($w, 0, 1));
        }
        $initials = $initials ?: 'MG';

        $roleLabel = match($role ?? '') {
            'admin' => 'Admin',
            'mahasiswa' => 'Mahasiswa',
            'pendaftar' => 'Pendaftar',
            'superuser' => 'Super User',
            default => 'Portal'
        };
    @endphp

    {{-- Top Bar Minimalis --}}
    <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
        <div class="flex items-center gap-3">
            {{-- Tombol Menu Mobile --}}
            <button type="button"
                    @click="sidebarOpen = !sidebarOpen"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden inline-flex items-center justify-center w-11 h-11 -ml-2 rounded-xl text-slate-700 hover:bg-slate-100 focus:outline-none transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            {{-- Brand --}}
            <a href="/" class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl theme-bg text-white flex items-center justify-center font-bold text-sm tracking-tight transition-colors">
                    MG
                </span>
                <div class="flex items-center gap-2.5">
                    <span class="text-lg font-bold tracking-tight text-[#0F172A]">Magistra</span>
                    <span class="hidden sm:inline-block text-xs font-medium px-2.5 py-0.5 rounded-full theme-soft">
                        {{ $roleLabel }}
                    </span>
                </div>
            </a>
        </div>

        {{-- Navigasi Kanan --}}
        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Pemilih 3 Tema BPS (Biru, Hijau, Oranye) --}}
            <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-[#F8FAFC] border border-slate-200" role="group" aria-label="Pilih tema warna BPS">
                <button type="button" @click="setTheme('biru')" :class="activeTheme === 'biru' ? 'ring-2 ring-[#0284C7] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#0284C7] transition cursor-pointer" title="Tema Biru BPS" aria-label="Tema Biru BPS"></button>
                <button type="button" @click="setTheme('hijau')" :class="activeTheme === 'hijau' ? 'ring-2 ring-[#16A34A] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#16A34A] transition cursor-pointer" title="Tema Hijau BPS" aria-label="Tema Hijau BPS"></button>
                <button type="button" @click="setTheme('oranye')" :class="activeTheme === 'oranye' ? 'ring-2 ring-[#EA580C] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#EA580C] transition cursor-pointer" title="Tema Oranye BPS" aria-label="Tema Oranye BPS"></button>
            </div>

            <a href="{{ route('home') }}"
               class="hidden md:inline-flex items-center px-3.5 py-2 rounded-xl text-sm font-medium text-slate-600 theme-hover-soft transition">
                Beranda Publik
            </a>

            <div class="relative" @click.outside="userDropdown = false">
                <button type="button"
                        @click="userDropdown = !userDropdown"
                        class="min-h-[40px] pl-2 pr-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#0F172A] flex items-center gap-2.5 transition focus:outline-none">
                    <span class="w-7 h-7 rounded-lg theme-bg text-white text-xs font-semibold flex items-center justify-center transition-colors">
                        {{ $initials }}
                    </span>
                    <span class="text-sm font-medium max-w-[120px] truncate hidden sm:inline-block">
                        {{ explode(' ', trim($name))[0] }}
                    </span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                {{-- Dropdown Akun --}}
                <div x-show="userDropdown"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-lg border border-slate-200 py-2 z-50">
                    <div class="px-4 py-3 border-b border-slate-100">
                        <p class="text-xs font-medium text-slate-400">Masuk sebagai ({{ $roleLabel }})</p>
                        <p class="text-sm font-semibold text-[#0F172A] truncate mt-0.5">{{ $name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $user->email ?? '' }}</p>
                    </div>

                    {{-- Pilihan Tema di Mobile / Dropdown --}}
                    <div class="sm:hidden px-4 py-2.5 border-b border-slate-100">
                        <p class="text-xs font-medium text-slate-500 mb-2">Tema Warna BPS</p>
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" @click="setTheme('biru')" class="py-1.5 rounded-lg border text-xs font-medium" :class="activeTheme === 'biru' ? 'border-[#0284C7] bg-[#F0F9FF] text-[#0284C7]' : 'border-slate-200 text-slate-600'">Biru</button>
                            <button type="button" @click="setTheme('hijau')" class="py-1.5 rounded-lg border text-xs font-medium" :class="activeTheme === 'hijau' ? 'border-[#16A34A] bg-[#F0FDF4] text-[#16A34A]' : 'border-slate-200 text-slate-600'">Hijau</button>
                            <button type="button" @click="setTheme('oranye')" class="py-1.5 rounded-lg border text-xs font-medium" :class="activeTheme === 'oranye' ? 'border-[#EA580C] bg-[#FFF7ED] text-[#EA580C]' : 'border-slate-200 text-slate-600'">Oranye</button>
                        </div>
                    </div>

                    <div class="py-1.5">
                        <a href="{{ route('profile.edit') }}"
                           class="block px-4 py-2.5 text-sm font-medium text-slate-700 theme-hover-soft transition">
                            Pengaturan Profil
                        </a>
                        <a href="{{ route('home') }}"
                           class="md:hidden block px-4 py-2.5 text-sm font-medium text-slate-700 theme-hover-soft transition">
                            Beranda Publik
                        </a>
                    </div>
                    <div class="border-t border-slate-100 pt-1.5">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-[#0F172A] transition">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Area Utama: Sidebar + Konten --}}
    <div class="flex min-h-[calc(100vh-4rem)]">

        {{-- Overlay Mobile --}}
        <div x-show="sidebarOpen"
             x-cloak
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[1px] lg:hidden"
             @click="sidebarOpen = false"></div>

        {{-- Sidebar Container (Drawer di HP, Sticky di Desktop) --}}
        <div class="fixed inset-y-0 left-0 z-50 w-72 lg:w-64 transform transition-transform duration-200 ease-out lg:sticky lg:top-16 lg:h-[calc(100vh-4rem)] lg:translate-x-0 lg:z-20 flex-shrink-0"
             :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            {{-- Header Drawer Khusus Mobile --}}
            <div class="lg:hidden h-16 px-5 bg-white border-b border-slate-200 flex items-center justify-between">
                <span class="text-base font-bold text-[#0F172A]">Menu {{ $roleLabel }}</span>
                <button type="button"
                        @click="sidebarOpen = false"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100">
                    Tutup
                </button>
            </div>
            <div class="h-[calc(100%-4rem)] lg:h-full">
                @include('layouts.sidebar.' . $role)
            </div>
        </div>

        {{-- Konten Utama --}}
        <main class="flex-1 min-w-0 px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
            <div class="panel-content max-w-7xl mx-auto">
                @if (session('success'))
                    <div class="mb-6 px-4 py-3.5 bg-[#ECFDF5] border border-[#059669]/25 text-[#059669] text-sm font-medium rounded-xl flex items-center justify-between gap-4">
                        <span>{{ session('success') }}</span>
                        <button type="button" @click="$el.parentElement.remove()" class="text-[#059669] hover:opacity-75 text-lg leading-none px-1" aria-label="Tutup">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 px-4 py-3.5 bg-white border-l-4 border-[#0F172A] border border-slate-200 text-[#0F172A] text-sm font-medium rounded-xl flex items-center justify-between gap-4 shadow-sm">
                        <span>{{ session('error') }}</span>
                        <button type="button" @click="$el.parentElement.remove()" class="text-slate-500 hover:text-[#0F172A] text-lg leading-none px-1" aria-label="Tutup">&times;</button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
