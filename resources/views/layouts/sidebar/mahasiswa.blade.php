@php
    $pendingIzin = auth()->user()->perizinans()->where('status', 'submitted')->count();
    $draftLogbook = auth()->user()->logbooks()->where('status', 'draft')->count();

    $navClass = fn (bool $active) => $active
        ? 'theme-soft font-semibold'
        : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 font-medium';
@endphp

<aside class="w-full h-full bg-white border-r border-slate-200 flex flex-col justify-between py-5 px-4 overflow-y-auto select-none">
    <nav class="space-y-1.5" aria-label="Menu Mahasiswa">
        <div class="px-3 pb-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menu Peserta</span>
        </div>

        <a href="{{ route('mahasiswa.dashboard') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('mahasiswa.dashboard')) }}">
            <span>Dashboard</span>
        </a>

        <a href="{{ route('mahasiswa.presensi.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('mahasiswa.presensi.index')) }}">
            <span>Presensi Harian</span>
        </a>

        <a href="{{ route('mahasiswa.presensi-lembur.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('mahasiswa.presensi-lembur.*')) }}">
            <span>Presensi Lembur</span>
        </a>

        <a href="{{ route('mahasiswa.logbook.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('mahasiswa.logbook.*')) }}">
            <span>Logbook</span>
            @if($draftLogbook > 0)
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                    {{ $draftLogbook }}
                </span>
            @endif
        </a>

        <a href="{{ route('mahasiswa.perizinan.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('mahasiswa.perizinan.*')) }}">
            <span>Pengajuan Izin</span>
            @if($pendingIzin > 0)
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full theme-bg text-white">
                    {{ $pendingIzin }}
                </span>
            @endif
        </a>
    </nav>

    <div class="pt-4 mt-6 border-t border-slate-100 px-3 flex items-center justify-between text-xs text-slate-500">
        <span>Status Magang</span>
        <span class="font-semibold text-[#059669]">Aktif</span>
    </div>
</aside>
