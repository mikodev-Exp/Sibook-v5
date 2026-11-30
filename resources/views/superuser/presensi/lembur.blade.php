@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Presensi Lembur Magang')

@section('content')
<div class="max-w-[1400px] mx-auto space-y-4">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs text-gray-500 font-medium">
        <span>Presensi</span>
        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-400">Presensi Lembur Magang</span>
    </nav>

    {{-- Judul Halaman --}}
    <h1 class="text-2xl lg:text-3xl font-extrabold text-gray-900 tracking-tight">
        Presensi Lembur Magang
    </h1>

    {{-- Tab Navigasi Presensi: Reguler vs Lembur --}}
    <div class="flex items-center gap-2 border-b border-gray-200 pb-1">
        <a href="{{ route('superuser.presensi.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 border-b-2 border-transparent text-xs font-medium text-gray-500 hover:text-gray-900 hover:border-gray-300 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            <span>Presensi Reguler</span>
        </a>
        <a href="{{ route('superuser.presensi.lembur') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 border-b-2 border-orange-600 text-xs font-bold text-orange-600">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Presensi Lembur</span>
        </a>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="p-3.5 bg-white rounded-xl border border-gray-150 shadow-xs flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div>
                <div class="text-[11px] text-gray-500 font-medium">Lembur Selesai</div>
                <div class="text-base font-extrabold text-gray-900">{{ $totalLemburSelesai }} Sesi</div>
            </div>
        </div>

        <div class="p-3.5 bg-white rounded-xl border border-gray-150 shadow-xs flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <div class="text-[11px] text-gray-500 font-medium">Total Akumulasi Durasi</div>
                <div class="text-base font-extrabold text-gray-900">
                    @php
                        $jam = intdiv($totalMenitLembur, 60);
                        $sisa = $totalMenitLembur % 60;
                    @endphp
                    {{ $jam > 0 ? "{$jam} jam " : '' }}{{ $sisa }} menit
                </div>
            </div>
        </div>

        <div class="p-3.5 bg-white rounded-xl border border-gray-150 shadow-xs flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div>
                <div class="text-[11px] text-gray-500 font-medium">Sesi Berjalan</div>
                <div class="text-base font-extrabold text-gray-900">{{ $totalLemburBerjalan }} Sesi</div>
            </div>
        </div>
    </div>

    {{-- Card Tabel Utama --}}
    <div id="lembur-table-container"
         class="bg-white rounded-2xl border border-gray-150 shadow-[0_1px_3px_rgba(0,0,0,0.02)] overflow-hidden flex flex-col min-h-[580px] lg:min-h-[calc(100vh-220px)]">
        
        {{-- Toolbar Atas --}}
        <div class="p-4 sm:p-5 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 border-b border-gray-100">
            <div>
                <div class="text-xs text-gray-500 font-medium">
                    Monitoring dan audit catatan presensi lembur mahasiswa magang beserta bukti pekerjaan.
                </div>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 justify-end">
                {{-- Form Filter --}}
                <form method="GET" action="{{ route('superuser.presensi.lembur') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">

                    {{-- Filter Dropdown Mahasiswa --}}
                    <div class="relative min-w-[200px] sm:min-w-[220px]">
                        <select name="user_id" 
                                onchange="this.form.submit()"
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
                           onchange="this.form.submit()"
                           title="Filter Tanggal"
                           class="text-xs bg-white border border-gray-200 rounded-lg text-gray-800 p-1.5 focus:outline-none focus:ring-1 focus:ring-orange-500 shadow-sm cursor-pointer">

                    {{-- Filter Tim --}}
                    <select name="tim" 
                            onchange="this.form.submit()"
                            class="text-xs bg-white border border-gray-200 rounded-lg text-gray-800 py-1.5 pl-2.5 pr-6 focus:outline-none focus:ring-1 focus:ring-orange-500 shadow-sm font-medium">
                        <option value="">Semua Tim</option>
                        @foreach(['Distribusi', 'ZI', 'PSS', 'POTIK', 'Sosial', 'TU', 'Neraca', 'Humas', 'IPDS', 'Umum', 'UKK'] as $t)
                            <option value="{{ $t }}" {{ request('tim') === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>

                    {{-- Filter Status --}}
                    <select name="status" 
                            onchange="this.form.submit()"
                            class="text-xs bg-white border border-gray-200 rounded-lg text-gray-800 py-1.5 pl-2.5 pr-6 focus:outline-none focus:ring-1 focus:ring-orange-500 shadow-sm font-medium">
                        <option value="">Semua Status</option>
                        <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="berjalan" {{ in_array(request('status'), ['berjalan', 'aktif']) ? 'selected' : '' }}>Berjalan</option>
                    </select>

                    {{-- Cari Nama / Alasan --}}
                    <div class="relative w-full sm:w-44">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text" 
                                name="search" 
                                value="{{ request('search') }}"
                                placeholder="Cari..." 
                                class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-gray-200 rounded-lg text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition shadow-sm">
                    </div>

                    {{-- Reset Filter --}}
                    @if(request('user_id') || request('tanggal') || request('tim') || request('status') || request('search'))
                        <a href="{{ route('superuser.presensi.lembur') }}" 
                           class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline px-1">
                            Reset
                        </a>
                    @endif
                </form>

                {{-- Tombol Export Rekap Presensi Lembur (.xlsx) --}}
                <a href="{{ route('superuser.presensi.lembur.export', request()->all()) }}"
                   title="Unduh rekapitulasi data presensi lembur sesuai filter yang dipilih"
                   class="no-async inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition shadow-sm flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export Rekap Lembur (.xlsx)</span>
                </a>
            </div>
        </div>

        {{-- Tabel Data Lembur --}}
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-150 bg-gray-50/70 text-[11px] font-semibold text-gray-500 tracking-wider">
                        <th class="py-3 px-4 font-mono-tag">MAHASISWA</th>
                        <th class="py-3 px-4 font-mono-tag">TANGGAL &amp; HARI</th>
                        <th class="py-3 px-4 font-mono-tag">TIM / DIVISI</th>
                        <th class="py-3 px-4 font-mono-tag">ALASAN LEMBUR</th>
                        <th class="py-3 px-4 font-mono-tag text-center">WAKTU MULAI &amp; SELESAI</th>
                        <th class="py-3 px-4 font-mono-tag text-center">DURASI</th>
                        <th class="py-3 px-4 font-mono-tag text-center">BUKTI FOTO</th>
                        <th class="py-3 px-4 font-mono-tag text-center">STATUS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs">
                    @forelse($lemburs as $lembur)
                        <tr class="hover:bg-gray-50/80 transition">
                            {{-- Mahasiswa --}}
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-gray-900 leading-snug">{{ $lembur->user->name ?? '-' }}</div>
                                <div class="text-[11px] text-gray-500 font-mono-tag">
                                    {{ $lembur->user->mahasiswaProfile?->nim ?? 'NIM -' }} &bull; {{ $lembur->user->mahasiswaProfile?->universitas ?? '-' }}
                                </div>
                            </td>

                            {{-- Tanggal & Hari --}}
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono-tag">
                                <div class="font-medium text-gray-900">
                                    {{ $lembur->tanggal ? \Carbon\Carbon::parse($lembur->tanggal)->translatedFormat('d F Y') : '-' }}
                                </div>
                                <div class="text-[10.5px] text-gray-400">
                                    {{ $lembur->tanggal ? \Carbon\Carbon::parse($lembur->tanggal)->translatedFormat('l') : '' }}
                                </div>
                            </td>

                            {{-- Tim --}}
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono-tag">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-zinc-100 text-zinc-800 border border-zinc-200">
                                    {{ $lembur->tim }}
                                </span>
                            </td>

                            {{-- Alasan --}}
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="text-xs text-gray-700 line-clamp-2" title="{{ $lembur->alasan }}">
                                    {{ $lembur->alasan }}
                                </div>
                            </td>

                            {{-- Waktu Mulai & Selesai --}}
                            <td class="py-3.5 px-4 text-center whitespace-nowrap font-mono-tag">
                                <div class="text-xs font-semibold text-gray-800">
                                    {{ $lembur->waktu_mulai ? $lembur->waktu_mulai->format('H:i') : '-' }}
                                    <span class="text-gray-400 mx-1">&rarr;</span>
                                    {{ $lembur->waktu_selesai ? $lembur->waktu_selesai->format('H:i') : '...' }}
                                </div>
                            </td>

                            {{-- Durasi --}}
                            <td class="py-3.5 px-4 text-center whitespace-nowrap font-mono-tag">
                                @if($lembur->durasi_menit > 0)
                                    @php
                                        $dJam = intdiv($lembur->durasi_menit, 60);
                                        $dMenit = $lembur->durasi_menit % 60;
                                    @endphp
                                    <span class="font-bold text-gray-900">
                                        {{ $dJam > 0 ? "{$dJam}j " : '' }}{{ $dMenit }}m
                                    </span>
                                @elseif(in_array($lembur->status, ['berjalan', 'aktif']))
                                    <span class="text-amber-600 font-semibold italic text-[11px]">Sedang Aktif</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- Bukti Foto GDrive --}}
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($lembur->link_bukti_foto)
                                    <a href="{{ $lembur->link_bukti_foto }}" target="_blank" rel="noopener noreferrer"
                                       class="no-async inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-mono-tag font-semibold transition border border-blue-200">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                        <span>BUKTI GDRIVE</span>
                                    </a>
                                @else
                                    <span class="text-gray-400 font-mono-tag text-xs">-</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="py-3.5 px-4 text-center whitespace-nowrap font-mono-tag">
                                @if($lembur->status === 'selesai')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        SELESAI
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        BERJALAN
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-16 text-center text-gray-400 font-mono-tag text-xs">
                                // BELUM ADA REKAPAN DATA PRESENSI LEMBUR
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="p-4 sm:p-5 border-t border-gray-150 bg-gray-50/50">
            {{ $lemburs->links() }}
        </div>
    </div>

</div>
@endsection
