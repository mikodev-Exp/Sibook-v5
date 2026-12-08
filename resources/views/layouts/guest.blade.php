<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme="biru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'MAGISTRA') }} - Portal Akses</title>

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
        html, body { font-family: 'Poppins', sans-serif; }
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
      class="min-h-full bg-[#F8FAFC] text-[#0F172A] antialiased flex flex-col justify-between">

    <header class="py-4 px-4 sm:px-8 flex items-center justify-between border-b border-slate-200 bg-white gap-3">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <div class="bg-[#F8FAFC] rounded-xl p-1.5 border border-slate-200 flex items-center justify-center shrink-0">
                <x-logo-bps class="h-6 sm:h-7 w-auto object-contain" />
            </div>
            <div class="flex items-center gap-2">
                <span class="text-lg font-bold tracking-tight text-[#0F172A]">MAGISTRA</span>
                <span class="text-xs font-medium text-slate-500 hidden sm:inline-block">BPS Kota Surabaya</span>
            </div>
        </a>

        <div class="flex items-center gap-3">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-[#F8FAFC] border border-slate-200" role="group" aria-label="Pilih tema warna BPS">
                <button type="button" @click="setTheme('biru')" :class="activeTheme === 'biru' ? 'ring-2 ring-[#0284C7] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#0284C7] transition cursor-pointer" title="Tema Biru BPS"></button>
                <button type="button" @click="setTheme('hijau')" :class="activeTheme === 'hijau' ? 'ring-2 ring-[#16A34A] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#16A34A] transition cursor-pointer" title="Tema Hijau BPS"></button>
                <button type="button" @click="setTheme('oranye')" :class="activeTheme === 'oranye' ? 'ring-2 ring-[#EA580C] ring-offset-1 scale-110' : 'opacity-65 hover:opacity-100'" class="w-3.5 h-3.5 rounded-full bg-[#EA580C] transition cursor-pointer" title="Tema Oranye BPS"></button>
            </div>
            <a href="{{ route('home') }}" class="text-sm font-medium text-slate-600 theme-hover-text transition whitespace-nowrap">
                Kembali ke Beranda
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center py-10 px-4 sm:px-6">
        <div class="w-full sm:max-w-md">
            {{ $slot }}
        </div>
    </main>

    <footer class="py-4 text-center text-xs text-slate-500 border-t border-slate-200 bg-white">
        &copy; {{ date('Y') }} Badan Pusat Statistik Kota Surabaya
    </footer>
</body>
</html>
