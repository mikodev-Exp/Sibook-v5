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
           @click="sidebarOpen = false"
           class="block px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('superuser.ujian.*')) }}">
            Ujian Magang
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
