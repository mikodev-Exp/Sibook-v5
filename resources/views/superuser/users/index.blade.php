@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Manajemen User & Alokasi Tim')

@section('content')
<div class="max-w-[1400px] mx-auto space-y-6" x-data="userManagementApp()">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs text-zinc-500 font-medium">
        <span>Master Console</span>
        <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-zinc-400">Manajemen User</span>
    </nav>

    {{-- Header Placard --}}
    <div class="bg-white rounded-3xl border border-zinc-200/80 p-6 sm:p-8 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-mono-tag text-zinc-400 uppercase tracking-widest mb-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>PARTICIPANT MANAGEMENT // TEAM ALLOCATION</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-zinc-950 tracking-tight">
                Manajemen Peserta &amp; Alokasi Tim
            </h1>
            <p class="text-xs text-zinc-500 mt-1 max-w-2xl leading-relaxed">
                Kelola distribusi peserta magang ke masing-masing tim kerja BPS Kota Surabaya, pantau pemenuhan kuota per rumpun keilmuan, dan sesuaikan data penempatan secara instan.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <div class="bg-zinc-50 border border-zinc-200/80 rounded-2xl px-5 py-3 text-right font-mono-tag">
                <span class="text-[10.5px] text-zinc-400 block uppercase">PESERTA MAGANG AKTIF</span>
                <span class="text-2xl font-bold text-zinc-950" id="summary-total-aktif" x-text="summary.total_aktif">{{ $totalPesertaAktif }}</span>
                <span class="text-[11px] text-zinc-500">Mahasiswa</span>
            </div>
        </div>
    </div>

    {{-- Kartu Ringkasan (Cards) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        
        {{-- Card 1: Distribusi Tim Kerja --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <h2 class="text-xs font-bold text-zinc-900 uppercase tracking-wider font-mono-tag">Alokasi Tim</h2>
                    </div>
                    <span class="text-[11px] font-mono-tag text-zinc-400">AKTIF</span>
                </div>

                <div class="grid grid-cols-2 gap-2 mt-3.5">
                    <template x-for="tim in summary.tim_counts" :key="tim.id">
                        <div class="flex items-center justify-between p-2 rounded-xl bg-zinc-50 border border-zinc-200/60 text-xs">
                            <span class="font-medium text-zinc-700 truncate mr-1" x-text="tim.nama"></span>
                            <span class="font-mono-tag font-bold text-zinc-950 px-1.5 py-0.5 rounded-md bg-white border border-zinc-200 text-[11px]" x-text="tim.count + ' org'"></span>
                        </div>
                    </template>
                    @foreach($timCounts as $t)
                        <div x-show="!summaryInitialized" class="flex items-center justify-between p-2 rounded-xl bg-zinc-50 border border-zinc-200/60 text-xs">
                            <span class="font-medium text-zinc-700 truncate mr-1">{{ $t['nama'] }}</span>
                            <span class="font-mono-tag font-bold text-zinc-950 px-1.5 py-0.5 rounded-md bg-white border border-zinc-200 text-[11px]">{{ $t['count'] }} org</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between text-xs">
                <span class="text-zinc-500 font-medium">Belum dialokasikan:</span>
                <span class="font-mono-tag font-bold px-2 py-0.5 rounded-md"
                      :class="summary.unassigned_count > 0 ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                      x-text="summary.unassigned_count + ' Peserta'">
                    {{ $unassignedCount }} Peserta
                </span>
            </div>
        </div>

        {{-- Card 2 & 3: Monitoring Kuota Rumpun Keilmuan (KuotaMagang::ringkasan) --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <h2 class="text-xs font-bold text-zinc-900 uppercase tracking-wider font-mono-tag">Kuota Rumpun Jurusan</h2>
                    </div>
                    <span class="text-[11px] font-mono-tag text-zinc-400">TERPAKAI / KUOTA MAKS</span>
                </div>

                <div class="space-y-3.5 mt-3.5">
                    <template x-for="k in summary.kuota_ringkasan" :key="k.id">
                        <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200/60">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <div class="font-bold text-zinc-800 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full"
                                          :class="k.status_color === 'red' ? 'bg-rose-500' : (k.status_color === 'yellow' ? 'bg-amber-500' : 'bg-emerald-500')"></span>
                                    <span x-text="k.nama"></span>
                                </div>
                                <div class="font-mono-tag text-zinc-600 text-[11px]">
                                    <span class="font-bold text-zinc-900" x-text="k.terpakai"></span> / <span x-text="k.kuota"></span>
                                    <span class="text-zinc-400 font-normal ml-1" x-text="'(Sisa ' + k.sisa + ')'"></span>
                                </div>
                            </div>
                            <div class="w-full bg-zinc-200 rounded-full h-1.5 overflow-hidden">
                                <div class="h-1.5 rounded-full transition-all duration-300"
                                     :class="k.status_color === 'red' ? 'bg-rose-500' : (k.status_color === 'yellow' ? 'bg-amber-500' : 'bg-emerald-500')"
                                     :style="'width: ' + k.persentase + '%'"></div>
                            </div>
                        </div>
                    </template>

                    @foreach($kuotaRingkasan as $k)
                        <div x-show="!summaryInitialized" class="p-3 rounded-xl bg-zinc-50 border border-zinc-200/60">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <div class="font-bold text-zinc-800 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full {{ $k->status_color === 'red' ? 'bg-rose-500' : ($k->status_color === 'yellow' ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                    <span>{{ $k->nama }}</span>
                                </div>
                                <div class="font-mono-tag text-zinc-600 text-[11px]">
                                    <span class="font-bold text-zinc-900">{{ $k->terpakai }}</span> / <span>{{ $k->kuota }}</span>
                                    <span class="text-zinc-400 font-normal ml-1">(Sisa {{ $k->sisa }})</span>
                                </div>
                            </div>
                            <div class="w-full bg-zinc-200 rounded-full h-1.5 overflow-hidden">
                                <div class="h-1.5 rounded-full {{ $k->status_color === 'red' ? 'bg-rose-500' : ($k->status_color === 'yellow' ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                     style="width: {{ $k->persentase }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between text-[11px] text-zinc-400 font-mono-tag">
                <span>Sinkronisasi otomatis dengan kuota magang</span>
                <span class="text-zinc-500">KuotaMagang::ringkasan()</span>
            </div>
        </div>

    </div>

    {{-- Tabel User & Toolbar --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 shadow-xs overflow-hidden flex flex-col min-h-[560px]">
        
        {{-- Toolbar Filter & Pencarian --}}
        <div class="p-4 sm:p-5 border-b border-zinc-100 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            <div class="text-xs text-zinc-500 font-medium">
                Total {{ $users->total() }} mahasiswa terdaftar dalam program magang.
            </div>

            <form method="GET" action="{{ route('superuser.users.index') }}" class="flex flex-wrap items-center gap-2">
                {{-- Filter Tim --}}
                <select name="tim_id" onchange="this.form.submit()"
                        class="text-xs bg-white border border-zinc-200 rounded-lg text-zinc-800 py-1.5 pl-2.5 pr-7 focus:outline-none focus:ring-1 focus:ring-zinc-900 shadow-xs font-medium">
                    <option value="">Semua Tim</option>
                    <option value="unassigned" {{ request('tim_id') === 'unassigned' ? 'selected' : '' }}>Belum Dialokasikan</option>
                    @foreach($daftarTim as $tim)
                        <option value="{{ $tim->id }}" {{ request('tim_id') == $tim->id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                    @endforeach
                </select>

                {{-- Filter Status Magang --}}
                <select name="status" onchange="this.form.submit()"
                        class="text-xs bg-white border border-zinc-200 rounded-lg text-zinc-800 py-1.5 pl-2.5 pr-7 focus:outline-none focus:ring-1 focus:ring-zinc-900 shadow-xs font-medium">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="no_magang" {{ request('status') === 'no_magang' ? 'selected' : '' }}>Belum Ada Magang</option>
                </select>

                {{-- Search Box --}}
                <div class="relative w-full sm:w-48">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-zinc-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Cari nama, email, universitas..."
                           class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-zinc-200 rounded-lg text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-900 shadow-xs">
                </div>

                {{-- Reset Link --}}
                @if(request('search') || request('tim_id') || request('status'))
                    <a href="{{ route('superuser.users.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline px-1">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Tabel Ringan User --}}
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-zinc-150 bg-zinc-50/70 text-[11px] font-semibold text-zinc-500 font-mono-tag">
                        <th class="py-3 px-4">MAHASISWA</th>
                        <th class="py-3 px-4">UNIVERSITAS</th>
                        <th class="py-3 px-4">RUMPUN JURUSAN</th>
                        <th class="py-3 px-4">TIM KERJA</th>
                        <th class="py-3 px-4 text-center">STATUS MAGANG</th>
                        <th class="py-3 px-4">PERIODE MAGANG</th>
                        <th class="py-3 px-4 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 text-zinc-800">
                    @forelse($users as $user)
                        @php
                            $profile = $user->mahasiswaProfile;
                            $magang = $user->magang;
                            $rawStatus = $magang?->status instanceof \App\Enums\StatusMagang 
                                ? $magang->status->value 
                                : (string)($magang?->status ?? '');
                            $isCompleted = $magang && ($rawStatus === 'completed' || ($magang->tanggal_selesai && now()->gt($magang->tanggal_selesai)));
                            $isActive = $magang && ($rawStatus === 'active') && !$isCompleted;
                        @endphp
                        <tr class="hover:bg-zinc-50/70 transition-colors"
                            id="row-user-{{ $user->id }}"
                            @mouseenter="prefetch({{ $user->id }})">
                            
                            {{-- Mahasiswa (Nama & Email, Klik Nama Membuka Popup) --}}
                            <td class="py-3.5 px-4">
                                <button type="button"
                                        @click="openModal({{ $user->id }})"
                                        class="text-left group focus:outline-none">
                                    <div class="font-bold text-zinc-900 group-hover:text-indigo-600 transition-colors">
                                        {{ $user->name }}
                                    </div>
                                    <div class="text-[11px] text-zinc-400 font-mono-tag">
                                        {{ $user->email }}
                                    </div>
                                </button>
                            </td>

                            {{-- Universitas --}}
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-zinc-800 truncate max-w-[200px]" title="{{ $profile?->universitas }}">
                                    {{ $profile?->universitas ?: '-' }}
                                </div>
                            </td>

                            {{-- Rumpun Jurusan --}}
                            <td class="py-3.5 px-4" id="cell-jurusan-{{ $user->id }}">
                                <div class="font-medium text-zinc-800" id="badge-jurusan-{{ $user->id }}">
                                    {{ $profile?->rumpunJurusan?->nama ?? ($profile?->jurusan ?: '-') }}
                                </div>
                                @if($profile?->program_studi && $profile->program_studi !== ($profile->rumpunJurusan?->nama ?? ''))
                                    <div class="text-[10.5px] text-zinc-400">
                                        Prodi: {{ $profile->program_studi }}
                                    </div>
                                @endif
                            </td>

                            {{-- Tim Kerja --}}
                            <td class="py-3.5 px-4" id="cell-tim-{{ $user->id }}">
                                @if($magang && $magang->tim)
                                    <span id="badge-tim-{{ $user->id }}" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        <span>{{ $magang->tim->nama }}</span>
                                    </span>
                                @else
                                    <span id="badge-tim-{{ $user->id }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-600 border border-zinc-200">
                                        <span>Belum dialokasikan</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Status Magang --}}
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($isActive)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @elseif($isCompleted)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-zinc-100 text-zinc-600 border border-zinc-200">
                                        Selesai
                                    </span>
                                @elseif($magang)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ $magang->status instanceof \App\Enums\StatusMagang ? $magang->status->label() : ucfirst($rawStatus) }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 font-mono-tag text-xs">-</span>
                                @endif
                            </td>

                            {{-- Periode Magang --}}
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono-tag text-xs text-zinc-600">
                                @if($magang && $magang->tanggal_mulai && $magang->tanggal_selesai)
                                    <div>{{ $magang->tanggal_mulai->translatedFormat('d M Y') }}</div>
                                    <div class="text-[10.5px] text-zinc-400">s/d {{ $magang->tanggal_selesai->translatedFormat('d M Y') }}</div>
                                @else
                                    <span class="text-zinc-400">-</span>
                                @endif
                            </td>

                            {{-- Tombol Aksi --}}
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <button type="button"
                                        @click="openModal({{ $user->id }})"
                                        @mouseenter="prefetch({{ $user->id }})"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-zinc-950 text-white hover:bg-zinc-800 text-xs font-semibold shadow-xs hover:shadow transition">
                                    <svg class="w-3.5 h-3.5 text-zinc-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    <span>Edit</span>
                                </button>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center text-zinc-400 text-xs font-mono-tag">
                                // TIDAK ADA DATA PESERTA MAGANG YANG COCOK DENGAN FILTER
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Pagination --}}
        <div class="p-4 sm:p-5 border-t border-zinc-100 bg-zinc-50/50 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-zinc-500">
                @if($users->total() > 0)
                    Menampilkan {{ $users->firstItem() }} - {{ $users->lastItem() }} dari {{ $users->total() }} peserta
                @else
                    Tidak ada peserta magang
                @endif
            </div>
            <div>
                {{ $users->links() }}
            </div>
        </div>

    </div>

    {{-- MODAL POPUP: Profil Read-Only & Form Edit Alokasi Tim --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-zinc-950/60 backdrop-blur-xs flex items-center justify-center p-4"
         @keydown.escape.window="if(modalOpen) closeModal()">
        
        <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-zinc-200 overflow-hidden flex flex-col max-h-[90vh]"
             @click.outside="closeModal()"
             x-trap="modalOpen">
            
            {{-- Modal Header --}}
            <div class="px-6 py-4.5 border-b border-zinc-100 bg-zinc-50/60 flex items-center justify-between">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-[10.5px] font-mono-tag text-zinc-400 uppercase tracking-widest">
                        <span>DATA PESERTA &bull; ALOKASI PENEMPATAN</span>
                    </div>
                    <h2 class="text-lg font-bold text-zinc-950" x-text="userData?.name || 'Memuat Data Peserta...'"></h2>
                </div>
                <button type="button"
                        @click="closeModal()"
                        class="w-8 h-8 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-500 hover:text-zinc-900 flex items-center justify-center transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 overflow-y-auto space-y-6">

                {{-- Alert Error jika ada --}}
                <div x-show="errorMessage" class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium">
                    <span x-text="errorMessage"></span>
                </div>

                {{-- Loading Skeleton State --}}
                <div x-show="loading" class="space-y-4 animate-pulse">
                    <div class="h-6 bg-zinc-200 rounded-md w-3/4"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="h-12 bg-zinc-100 rounded-xl"></div>
                        <div class="h-12 bg-zinc-100 rounded-xl"></div>
                        <div class="h-12 bg-zinc-100 rounded-xl"></div>
                        <div class="h-12 bg-zinc-100 rounded-xl"></div>
                    </div>
                    <div class="h-20 bg-zinc-100 rounded-xl"></div>
                </div>

                {{-- Konten Utama (Muncul saat !loading) --}}
                <div x-show="!loading && userData" class="space-y-6">

                    {{-- 1. BAGIAN ATAS: Profil User (Read-Only) --}}
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-[11px] font-mono-tag font-bold uppercase tracking-wider text-zinc-400">Informasi Mahasiswa &amp; Magang</span>
                            <div class="h-px bg-zinc-100 flex-1"></div>
                        </div>

                        {{-- User Bio Badge & Pasfoto --}}
                        <div class="flex items-start gap-4 p-4 rounded-2xl bg-zinc-50 border border-zinc-200/70 mb-4">
                            <template x-if="userData?.profile?.link_pasfoto">
                                <a :href="userData.profile.link_pasfoto" target="_blank" rel="noopener noreferrer" title="Lihat Foto Asli">
                                    <img :src="userData.profile.link_pasfoto" alt="Pasfoto" class="w-14 h-14 rounded-xl object-cover border border-zinc-200 shadow-xs hover:opacity-80 transition" />
                                </a>
                            </template>
                            <template x-if="!userData?.profile?.link_pasfoto">
                                <div class="w-14 h-14 rounded-xl bg-zinc-950 text-white font-mono-tag font-bold flex items-center justify-center text-base shadow-xs">
                                    <span x-text="userData?.name ? userData.name.substring(0, 2).toUpperCase() : 'M'"></span>
                                </div>
                            </template>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-base font-extrabold text-zinc-950 truncate" x-text="userData?.name"></h3>
                                <div class="text-xs text-zinc-500 font-mono-tag truncate" x-text="userData?.email"></div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-2" x-show="userData?.profile?.jenis_kelamin">
                                    <span class="px-2 py-0.5 rounded-md text-[10.5px] font-mono-tag bg-white border border-zinc-200 text-zinc-700"
                                          x-text="'Gender: ' + (userData?.profile?.jenis_kelamin || '-')"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Rincian Profil --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="p-3 rounded-xl bg-white border border-zinc-200/70">
                                <span class="text-[10px] font-mono-tag text-zinc-400 block uppercase">Universitas &amp; Prodi</span>
                                <div class="font-bold text-zinc-900 mt-0.5" x-text="userData?.profile?.universitas || '-'"></div>
                                <div class="text-zinc-500 text-[11px]" x-text="'Prodi: ' + (userData?.profile?.program_studi || '-')"></div>
                            </div>

                            <div class="p-3 rounded-xl bg-white border border-zinc-200/70">
                                <span class="text-[10px] font-mono-tag text-zinc-400 block uppercase">Kontak &amp; Sosial Media</span>
                                <div class="font-bold text-zinc-900 mt-0.5 font-mono-tag" x-text="userData?.profile?.no_hp || '-'"></div>
                                <div class="text-zinc-500 text-[11px]" x-text="'IG: ' + (userData?.profile?.username_ig || '-')"></div>
                            </div>

                            <div class="p-3 rounded-xl bg-white border border-zinc-200/70">
                                <span class="text-[10px] font-mono-tag text-zinc-400 block uppercase">Dosen Pembimbing</span>
                                <div class="font-bold text-zinc-900 mt-0.5" x-text="userData?.profile?.nama_dosen_pembimbing || '-'"></div>
                                <div class="text-zinc-500 text-[11px] font-mono-tag" x-text="'No HP: ' + (userData?.profile?.no_hp_dosen_pembimbing || '-')"></div>
                            </div>

                            <div class="p-3 rounded-xl bg-white border border-zinc-200/70">
                                <span class="text-[10px] font-mono-tag text-zinc-400 block uppercase">BPJS &amp; Asuransi Kegiatan</span>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold"
                                          :class="userData?.profile?.punya_bpjs ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-zinc-100 text-zinc-500'">
                                        <span x-text="userData?.profile?.punya_bpjs ? 'BPJS: Ada' : 'BPJS: Tidak Ada'"></span>
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold"
                                          :class="userData?.profile?.asuransi_kegiatan ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-zinc-100 text-zinc-500'">
                                        <span x-text="userData?.profile?.asuransi_kegiatan ? 'Asuransi: Ada' : 'Asuransi: -'"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="sm:col-span-2 p-3 rounded-xl bg-zinc-50 border border-zinc-200/70">
                                <span class="text-[10px] font-mono-tag text-zinc-400 block uppercase">Periode &amp; Status Magang</span>
                                <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
                                    <div class="font-bold text-zinc-900 font-mono-tag text-[12px]" x-text="userData?.magang?.periode || 'Belum terdaftar periode magang'"></div>
                                    <template x-if="userData?.magang">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold font-mono-tag"
                                              :class="userData.magang.status_color === 'emerald' ? 'bg-emerald-100 text-emerald-800' : 'bg-zinc-200 text-zinc-700'"
                                              x-text="userData.magang.status_label"></span>
                                    </template>
                                </div>
                                <div class="text-[10.5px] text-zinc-500 font-mono-tag mt-0.5" x-text="'No. Surat: ' + (userData?.magang?.no_surat || '-')"></div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. BAGIAN BAWAH: Form Edit Alokasi Tim --}}
                    <div class="pt-2">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-[11px] font-mono-tag font-bold uppercase tracking-wider text-indigo-600">Form Alokasi Tim</span>
                            <div class="h-px bg-indigo-100 flex-1"></div>
                        </div>

                        <div class="bg-indigo-50/50 border border-indigo-100 rounded-2xl p-4 sm:p-5">
                            
                            {{-- Dropdown Tim --}}
                            <div>
                                <label for="form-tim" class="block text-xs font-bold text-zinc-900 mb-1">
                                    Tim Penempatan Utama:
                                </label>
                                <select id="form-tim"
                                        x-model="formData.tim_id"
                                        class="w-full text-xs bg-white border border-zinc-300 rounded-xl text-zinc-900 py-2.5 px-3 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-xs font-medium">
                                    <option value="">-- Belum Dialokasikan --</option>
                                    @foreach($daftarTim as $tim)
                                        <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-zinc-500 mt-1">
                                    Nama tim akan langsung ditampilkan di profil akun mahasiswa dan menjadi unit kerja presensi lembur/logbook.
                                </p>
                                <template x-if="errors?.tim_id">
                                    <p class="text-[11px] text-rose-600 mt-1 font-semibold" x-text="errors.tim_id[0]"></p>
                                </template>
                            </div>

                        </div>
                    </div>

                </div>

            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-4 border-t border-zinc-100 bg-zinc-50 flex items-center justify-between">
                <button type="button"
                        @click="closeModal()"
                        class="px-4 py-2 rounded-xl border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-100 text-xs font-semibold transition">
                    Tutup
                </button>

                <button type="button"
                        @click="saveModal()"
                        :disabled="saving || loading || !userData"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 text-white hover:bg-zinc-800 disabled:opacity-50 text-xs font-bold shadow-sm transition">
                    <template x-if="saving">
                        <svg class="animate-spin -ml-1 mr-1 h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                </button>
            </div>

        </div>
    </div>

</div>

{{-- Script Alpine.js untuk Fast Modal, In-Memory Caching, dan Prefetch --}}
<script>
function userManagementApp() {
    return {
        modalOpen: false,
        activeUserId: null,
        loading: false,
        saving: false,
        errorMessage: '',
        errors: {},
        userData: null,
        formData: {
            tim_id: ''
        },
        cache: {},
        summaryInitialized: false,
        summary: {
            total_aktif: {{ $totalPesertaAktif }},
            unassigned_count: {{ $unassignedCount }},
            tim_counts: @json($timCounts),
            kuota_ringkasan: @json($kuotaRingkasan)
        },

        init() {
            this.summaryInitialized = true;
        },

        // Prefetch data user saat cursor hover di baris/tombol
        prefetch(userId) {
            if (this.cache[userId]) return;

            fetch(`/superuser/users/${userId}`, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(res => res.ok ? res.json() : null)
            .then(data => {
                if (data) {
                    this.cache[userId] = data;
                }
            })
            .catch(() => {});
        },

        // Buka popup modal secara instan (pakai cache jika ada)
        openModal(userId) {
            this.activeUserId = userId;
            this.modalOpen = true;
            this.errorMessage = '';
            this.errors = {};

            // Jika sudah ada di cache, gunakan langsung tanpa delay
            if (this.cache[userId]) {
                this.userData = this.cache[userId];
                this.formData.tim_id = this.userData.magang?.tim_id || '';
                this.loading = false;
                return;
            }

            // Jika belum ada di cache, fetch dari server
            this.loading = true;
            this.userData = null;

            fetch(`/superuser/users/${userId}`, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(async res => {
                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.message || 'Gagal memuat profil user.');
                }
                return res.json();
            })
            .then(data => {
                this.userData = data;
                this.cache[userId] = data;
                this.formData.tim_id = data.magang?.tim_id || '';
                this.loading = false;
            })
            .catch(err => {
                this.errorMessage = err.message;
                this.loading = false;
            });
        },

        // Simpan perubahan via PATCH JSON tanpa reload halaman
        saveModal() {
            if (!this.activeUserId || this.saving) return;

            this.saving = true;
            this.errorMessage = '';
            this.errors = {};

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            fetch(`/superuser/users/${this.activeUserId}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    tim_id: this.formData.tim_id ? parseInt(this.formData.tim_id) : null
                })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    if (res.status === 422 && data.errors) {
                        this.errors = data.errors;
                        throw new Error(data.message || 'Harap periksa kembali isian form.');
                    }
                    throw new Error(data.message || 'Terjadi kesalahan saat menyimpan data.');
                }
                return data;
            })
            .then(response => {
                // Update cache lokal user ini
                if (this.cache[this.activeUserId]) {
                    if (this.cache[this.activeUserId].magang) {
                        this.cache[this.activeUserId].magang.tim_id = response.row.tim_id;
                        this.cache[this.activeUserId].magang.tim_nama = response.row.tim_nama;
                    }
                    if (this.cache[this.activeUserId].profile) {
                        this.cache[this.activeUserId].profile.jurusan_id = response.row.jurusan_id;
                        this.cache[this.activeUserId].profile.rumpun_jurusan = response.row.jurusan_nama;
                    }
                }

                // Update DOM baris tabel secara dinamis
                const timBadge = document.getElementById(`badge-tim-${this.activeUserId}`);
                if (timBadge) {
                    if (response.row.tim_id) {
                        timBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200';
                        timBadge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span><span>${this.escapeHtml(response.row.tim_nama)}</span>`;
                    } else {
                        timBadge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-600 border border-zinc-200';
                        timBadge.innerHTML = `<span>Belum dialokasikan</span>`;
                    }
                }

                const jurusanBadge = document.getElementById(`badge-jurusan-${this.activeUserId}`);
                if (jurusanBadge) {
                    jurusanBadge.textContent = response.row.jurusan_nama || '-';
                }

                // Update summary stats
                if (response.summary) {
                    this.summary.total_aktif = response.summary.total_aktif;
                    this.summary.unassigned_count = response.summary.unassigned_count;
                    this.summary.tim_counts = response.summary.tim_counts;
                    this.summary.kuota_ringkasan = response.summary.kuota_ringkasan;
                }

                this.saving = false;
                this.closeModal();
            })
            .catch(err => {
                this.errorMessage = err.message;
                this.saving = false;
            });
        },

        closeModal() {
            this.modalOpen = false;
            this.activeUserId = null;
            this.errorMessage = '';
            this.errors = {};
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };
}
</script>
@endsection
