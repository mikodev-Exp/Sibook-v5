@php
    $navClass = fn (bool $active) => $active
        ? 'theme-soft font-semibold'
        : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 font-medium';
@endphp

<aside class="w-full h-full bg-white border-r border-slate-200 flex flex-col justify-between py-5 px-4 overflow-y-auto select-none">
    <nav class="space-y-1.5" aria-label="Menu Pendaftar">
        <div class="px-3 pb-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menu Pendaftar</span>
        </div>

        <a href="{{ route('pendaftar.dashboard') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('pendaftar.dashboard')) }}">
            Status Permohonan
        </a>

        <a href="{{ route('pendaftar.ujian.index') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('pendaftar.ujian.*')) }}">
            Ujian Kompetensi
        </a>
    </nav>

    <div class="pt-4 mt-6 border-t border-slate-100 px-3 flex items-center justify-between text-xs text-slate-500">
        <span>Pendaftaran #{{ str_pad(auth()->id(), 4, '0', STR_PAD_LEFT) }}</span>
        <span class="font-semibold text-[#059669]">Terdaftar</span>
    </div>
</aside>
