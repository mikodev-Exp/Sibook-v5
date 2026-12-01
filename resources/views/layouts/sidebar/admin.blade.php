@php
    $permohonanPendingCount = \App\Models\PermohonanMagang::where('status', 'submitted')->count();
    $userRegisterCount = \App\Models\User::role('pendaftar')->count();
    $perizinanPendingCount = \App\Models\Perizinan::where('status', 'submitted')->count();

    $navClass = fn (bool $active) => $active
        ? 'theme-soft font-semibold'
        : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 font-medium';
@endphp

<aside class="w-full h-full bg-white border-r border-slate-200 flex flex-col justify-between py-5 px-4 overflow-y-auto select-none">
    <nav class="space-y-1.5" aria-label="Menu Admin">
        <div class="px-3 pb-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menu Admin</span>
        </div>

        <a href="{{ route('admin.dashboard') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.dashboard')) }}">
            <span>Dashboard</span>
        </a>

        <a href="{{ route('admin.permohonan.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.permohonan.*')) }}">
            <span>Permohonan Magang</span>
            @if($permohonanPendingCount > 0)
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full theme-bg text-white">
                    {{ $permohonanPendingCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('admin.mahasiswa.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.mahasiswa.*')) }}">
            <span>Mahasiswa Magang</span>
        </a>

        <a href="{{ route('admin.persyaratan-magang.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.persyaratan-magang.*', 'admin.requirement-magang.*')) }}">
            <span>Persyaratan &amp; Kuota</span>
        </a>

        <a href="{{ route('admin.logbook.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.logbook.*')) }}">
            <span>Logbook</span>
        </a>

        <a href="{{ route('admin.perizinan.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.perizinan.*')) }}">
            <span>Pengajuan Izin</span>
            @if($perizinanPendingCount > 0)
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full theme-bg text-white">
                    {{ $perizinanPendingCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('admin.presensi.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.presensi.index')) }}">
            <span>Rekap Presensi</span>
        </a>

        <a href="{{ route('admin.presensi.lembur') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.presensi.lembur*')) }}">
            <span>Presensi Lembur</span>
        </a>

        <a href="{{ route('admin.presensi.manual') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.presensi.manual')) }}">
            <span>Presensi Manual</span>
        </a>

        <a href="{{ route('admin.user-register.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[15px] transition {{ $navClass(request()->routeIs('admin.user-register.*')) }}">
            <span>User Register</span>
            @if($userRegisterCount > 0)
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                    {{ $userRegisterCount }}
                </span>
            @endif
        </a>
    </nav>

    <div class="pt-4 mt-6 border-t border-slate-100 px-3 flex items-center justify-between text-xs text-slate-500">
        <span>BPS Kota Surabaya</span>
        <span class="font-semibold text-[#059669]">Aktif</span>
    </div>
</aside>
