@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Presensi Magang')

@section('content')
<div class="max-w-[1400px] mx-auto space-y-4">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs text-gray-500 font-medium">
        <span>Presensi</span>
        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-400">Presensi Magang</span>
    </nav>

    {{-- Judul Halaman --}}
    <h1 class="text-2xl lg:text-3xl font-extrabold text-gray-900 tracking-tight">
        Presensi Magang
    </h1>

    {{-- Tab Navigasi Presensi: Reguler vs Lembur --}}
    <div class="flex items-center gap-2 border-b border-gray-200 pb-1">
        <a href="{{ route('superuser.presensi.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 border-b-2 border-orange-600 text-xs font-bold text-orange-600">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            <span>Presensi Reguler</span>
        </a>
        <a href="{{ route('superuser.presensi.lembur') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 border-b-2 border-transparent text-xs font-medium text-gray-500 hover:text-gray-900 hover:border-gray-300 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Presensi Lembur</span>
        </a>
    </div>

    {{-- Card Tabel Utama --}}
    <div id="presensi-table-container"
         data-async-container
         @click="SiBookAsync.handleClick($event, 'presensi-table-container')"
         class="bg-white rounded-2xl border border-gray-150 shadow-[0_1px_3px_rgba(0,0,0,0.02)] overflow-hidden flex flex-col min-h-[580px] lg:min-h-[calc(100vh-220px)]">
        
        {{-- Toolbar Atas --}}
        <div class="p-4 sm:p-5 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 border-b border-gray-100">
            <div>
                <div class="text-xs text-gray-500 font-medium">
                    Monitoring presensi GPS dan luar kantor mahasiswa magang.
                </div>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 justify-end">
                {{-- Form Filter Terpadu --}}
                <form method="GET" action="{{ route('superuser.presensi.index') }}" 
                      @submit.prevent="SiBookAsync.handleFormSubmit($event, 'presensi-table-container')"
                      class="flex flex-wrap items-center gap-2 w-full sm:w-auto">

                    {{-- Filter Dropdown Mahasiswa Terdaftar Otomatis --}}
                    <div class="relative min-w-[200px] sm:min-w-[220px]">
                        <select name="user_id" 
                                @change="SiBookAsync.handleFormSubmit($event, 'presensi-table-container')"
                                class="w-full text-xs bg-white border border-gray-200 rounded-lg text-gray-800 py-1.5 pl-3 pr-7 focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition shadow-sm font-medium">
                            <option value="">Semua Mahasiswa ({{ $daftarMahasiswa->count() }})</option>
                            @foreach($daftarMahasiswa as $mhs)
                                <option value="{{ $mhs->id }}" {{ request('user_id') == $mhs->id ? 'selected' : '' }}>
                                    {{ $mhs->name }} {{ $mhs->mahasiswaProfile?->universitas ? '— ' . $mhs->mahasiswaProfile->universitas : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Tanggal --}}
                    <input type="date" 
                           name="tanggal" 
                           value="{{ request('tanggal') }}" 
                           @change="SiBookAsync.handleFormSubmit($event, 'presensi-table-container')"
                           title="Filter Tanggal"
                           class="text-xs bg-white border border-gray-200 rounded-lg text-gray-800 p-1.5 focus:outline-none focus:ring-1 focus:ring-orange-500 shadow-sm cursor-pointer">

                    {{-- Filter Bulan / Periode --}}
                    <input type="month" 
                           name="bulan" 
                           value="{{ request('bulan') }}" 
                           @change="SiBookAsync.handleFormSubmit($event, 'presensi-table-container')"
                           title="Filter Bulan (Periode)"
                           class="text-xs bg-white border border-gray-200 rounded-lg text-gray-800 p-1.5 focus:outline-none focus:ring-1 focus:ring-orange-500 shadow-sm cursor-pointer font-medium">

                    {{-- Filter Status --}}
                    <select name="status" 
                            @change="SiBookAsync.handleFormSubmit($event, 'presensi-table-container')"
                            class="text-xs bg-white border border-gray-200 rounded-lg text-gray-800 py-1.5 pl-2.5 pr-6 focus:outline-none focus:ring-1 focus:ring-orange-500 shadow-sm font-medium">
                        <option value="">Semua Status</option>
                        <option value="hadir" {{ request('status') === 'hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="terlambat" {{ request('status') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="izin" {{ request('status') === 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="sakit" {{ request('status') === 'sakit' ? 'selected' : '' }}>Sakit</option>
                    </select>

                    {{-- Cari Nama / Kata Kunci --}}
                    <div class="relative w-full sm:w-44">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text" 
                               name="search" 
                               value="{{ request('search') }}"
                               @input.debounce.300ms="SiBookAsync.handleSearch($event, 'presensi-table-container')"
                               placeholder="Cari..." 
                               class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-gray-200 rounded-lg text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition shadow-sm">
                    </div>

                    {{-- Opsi Sertakan Rekap Lembur --}}
                    <label class="inline-flex items-center gap-1.5 text-xs text-gray-700 font-medium cursor-pointer select-none px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition">
                        <input type="checkbox" 
                               name="termasuk_lembur" 
                               value="1" 
                               {{ request('termasuk_lembur') ? 'checked' : '' }}
                               @change="SiBookAsync.handleFormSubmit($event, 'presensi-table-container')"
                               class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                        <span>Termasuk Lembur</span>
                    </label>

                    {{-- Reset Filter --}}
                    @if(request('user_id') || request('tanggal') || request('bulan') || request('status') || request('search') || request('termasuk_lembur'))
                        <a href="{{ route('superuser.presensi.index') }}" 
                           class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline px-1">
                            Reset
                        </a>
                    @endif
                </form>

                {{-- Tombol Export Rekap Kehadiran Sesuai Template Resmi (.xlsx) --}}
                <a href="{{ route('superuser.presensi.export-rekap', request()->all()) }}"
                   title="Unduh file Rekap Kehadiran resmi (dilengkapi tabel keterlambatan, rekapitulasi, dan penilaian) per mahasiswa"
                   class="no-async inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white rounded-lg text-xs font-semibold transition shadow-sm flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Rekap Kehadiran</span>
                </a>

                {{-- Tombol Export Presensi Harian (.xlsx) --}}
                <a href="{{ route('superuser.presensi.export', request()->all()) }}"
                   title="Unduh log data presensi sesuai filter"
                   class="no-async inline-flex items-center gap-1.5 px-3 py-1.5 bg-zinc-800 hover:bg-zinc-900 text-white rounded-lg text-xs font-semibold transition shadow-sm flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export Presensi (.xlsx)</span>
                </a>
            </div>
        </div>

        {{-- Banner Info Mahasiswa Terpilih untuk Rekap --}}
        @if($selectedUser = $daftarMahasiswa->firstWhere('id', request('user_id')))
            @php
                $mhsTotalMenit = $selectedUser->totalMenitTerlambat();
            @endphp
            <div class="px-5 py-3 bg-orange-50/70 border-b border-orange-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#EA580C] animate-pulse"></span>
                    <span class="text-gray-600">Rekap Presensi Mahasiswa:</span>
                    <span class="font-bold text-gray-900">{{ $selectedUser->name }}</span>
                    @if($selectedUser->mahasiswaProfile?->universitas)
                        <span class="text-gray-500 font-medium">• {{ $selectedUser->mahasiswaProfile->universitas }}</span>
                    @endif
                    @if($selectedUser->mahasiswaProfile?->nim)
                        <span class="text-gray-400 font-mono text-[11px]">(NIM: {{ $selectedUser->mahasiswaProfile->nim }})</span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 ml-2 px-2.5 py-1 rounded-lg border font-mono text-xs {{ $mhsTotalMenit > 0 ? 'bg-rose-50 text-rose-700 border-rose-200 font-bold' : 'bg-emerald-50 text-emerald-700 border-emerald-200 font-medium' }}">
                        <span>Tanggungan Keterlambatan:</span>
                        <span class="underline">{{ $selectedUser->formattedTotalTerlambat() }}</span>
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-[11px] text-gray-500 font-medium">Total: {{ $presensis->total() }} catatan</span>
                    <a href="{{ route('superuser.presensi.index', request()->except(['user_id', 'page'])) }}" 
                       class="inline-flex items-center gap-1 font-semibold text-[#EA580C] hover:text-orange-800">
                        <span>Tampilkan Semua</span>
                        <span>&times;</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Tabel Presensi --}}
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-gray-100 font-semibold text-gray-700 bg-white">
                        <th class="py-3.5 pl-6 pr-3">Mahasiswa</th>
                        <th class="py-3.5 px-3">Tanggal</th>
                        <th class="py-3.5 px-3">Jam Masuk</th>
                        <th class="py-3.5 px-3">Jam Pulang</th>
                        <th class="py-3.5 px-3">Tipe Presensi</th>
                        <th class="py-3.5 px-3">Jarak Masuk</th>
                        <th class="py-3.5 pl-3 pr-6">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-800">
                    @forelse($presensis as $presensi)
                        @php
                            $status = $presensi->status?->value ?? (string) $presensi->status;
                            $statusBadge = match($status) {
                                'hadir' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'terlambat' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'izin' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'sakit' => 'bg-purple-50 text-purple-700 border-purple-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="py-4 pl-6 pr-3 font-semibold text-gray-900">
                                {{ $presensi->user->name ?? '-' }}
                            </td>
                            <td class="py-4 px-3 text-gray-600 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($presensi->tanggal)->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-4 px-3 font-mono text-xs text-gray-800">
                                <div>{{ $presensi->jam_masuk ? substr($presensi->jam_masuk, 0, 5) : '-' }}</div>
                                @if($presensi->menit_terlambat > 0)
                                    <div class="text-[10px] font-semibold text-rose-600 mt-0.5">
                                        +{{ $presensi->menit_terlambat }} mnt
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-3 font-mono text-xs text-gray-800">
                                {{ $presensi->jam_pulang ? substr($presensi->jam_pulang, 0, 5) : '-' }}
                            </td>
                            <td class="py-4 px-3">
                                <span class="capitalize text-xs font-medium text-gray-700">
                                    {{ str_replace('_', ' ', $presensi->tipe_presensi ?? 'kantor') }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-xs text-gray-500 font-mono">
                                {{ $presensi->jarak_masuk_m ? round($presensi->jarak_masuk_m) . ' m' : '-' }}
                            </td>
                            <td class="py-4 pl-3 pr-6">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $statusBadge }}">
                                    <span>{{ ucfirst($status) }}</span>
                                    @if($presensi->menit_terlambat > 0)
                                        <span class="font-bold text-[11px]">({{ $presensi->menit_terlambat }}m)</span>
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-gray-400">Belum ada catatan presensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Informasi & Pagination --}}
        <div class="mt-auto px-5 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-2 bg-gray-50/40">
            <div class="text-xs text-gray-500">
                @if($presensis->total() > 0)
                    Menampilkan {{ $presensis->firstItem() }} - {{ $presensis->lastItem() }} dari {{ $presensis->total() }} data
                @else
                    Tidak ada data presensi
                @endif
            </div>
            @if($presensis->hasPages())
                <div>
                    {{ $presensis->links() }}
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
