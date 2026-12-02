@php
    $navClass = fn (bool $active) => $active
        ? 'theme-soft font-semibold'
        : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 font-medium';
@endphp

<aside class="w-full h-full bg-white border-r border-slate-200 flex flex-col justify-between py-5 px-4 overflow-y-auto select-none">
    <nav class="space-y-1.5" aria-label="Menu Super User">
        <div class="px-3 pb-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menu Super User</span>
        </div>

        <a href="{{ route('superuser.dashboard') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('superuser.dashboard')) }}">
            Dashboard
        </a>

        <a href="{{ route('superuser.users.index') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('superuser.users.*')) }}">
            User
        </a>

        <a href="{{ route('superuser.permohonan.index') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('superuser.permohonan.*')) }}">
            Finalisasi Magang
        </a>

        <a href="{{ route('superuser.presensi.index') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('superuser.presensi.*')) }}">
            Rekap Presensi
        </a>

        <a href="{{ route('superuser.ujian.index') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13px] transition-all duration-150
                  {{ request()->routeIs('superuser.ujian.*') 
                     ? 'bg-zinc-950 text-white font-semibold shadow-sm' 
                     : 'text-zinc-600 hover:text-zinc-950 hover:bg-zinc-100/80 font-normal' }}">
            <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('superuser.ujian.*') ? 'text-white' : 'text-zinc-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Ujian Magang</span>
        </a>

        <a href="{{ route('superuser.pengaturan.index') }}"
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('superuser.pengaturan.*')) }}">
            Pengaturan Sistem
        </a>
    </nav>

    <div class="pt-4 mt-6 border-t border-slate-100 px-3 flex items-center justify-between text-xs text-slate-500">
        <span>BPS Kota Surabaya</span>
        <span class="font-semibold theme-text">Super User</span>
    </div>
</aside>
