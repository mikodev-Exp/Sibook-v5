@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Manajemen User & Alokasi Tim')

@section('content')
<div class="max-w-[1400px] mx-auto space-y-6" x-data="userManagementApp()">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
        <span>Super User</span>
        <span>/</span>
        <span class="text-slate-700">Manajemen User</span>
    </nav>

    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Alokasi Peserta</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                Manajemen Peserta &amp; Alokasi Tim
            </h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl leading-relaxed">
                Atur penempatan peserta magang ke masing-masing tim kerja BPS Kota Surabaya dan pantau pemenuhan kuota.
            </p>
        </div>

        <div class="theme-soft border theme-border-soft rounded-2xl px-5 py-3.5 text-left md:text-right shrink-0">
            <span class="text-xs font-medium block">Peserta Magang Aktif</span>
            <span class="text-2xl font-bold text-[#0F172A]" id="summary-total-aktif" x-text="summary.total_aktif">{{ $totalPesertaAktif }}</span>
            <span class="text-xs text-slate-600">Mahasiswa</span>
        </div>
    </div>

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Card 1: Distribusi Tim Kerja --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Alokasi Tim</h2>
                    <span class="text-xs font-medium text-[#059669]">Aktif</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5 mt-4">
                    <template x-for="tim in summary.tim_counts" :key="tim.id">
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs">
                            <span class="font-medium text-slate-700 truncate mr-1" x-text="tim.nama"></span>
                            <span class="font-semibold text-[#0F172A] shrink-0" x-text="tim.count + ' org'"></span>
                        </div>
                    </template>
                    @foreach($timCounts as $t)
                        <div x-show="!summaryInitialized" class="flex items-center justify-between p-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs">
                            <span class="font-medium text-slate-700 truncate mr-1">{{ $t['nama'] }}</span>
                            <span class="font-semibold text-[#0F172A] shrink-0">{{ $t['count'] }} org</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500 font-medium">Belum dialokasikan:</span>
                <span class="font-semibold px-2.5 py-0.5 rounded-full"
                      :class="summary.unassigned_count > 0 ? 'bg-slate-100 text-[#0F172A]' : 'bg-[#ECFDF5] text-[#059669]'"
                      x-text="summary.unassigned_count + ' Peserta'">
                    {{ $unassignedCount }} Peserta
                </span>
            </div>
        </div>

        {{-- Card 2 & 3: Monitoring Kuota Rumpun Keilmuan --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Kuota Rumpun Jurusan</h2>
                    <span class="text-xs text-slate-500">Terpakai / Kuota Maksimal</span>
                </div>

                <div class="space-y-3.5 mt-4">
                    <template x-for="k in summary.kuota_ringkasan" :key="k.id">
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200">
                            <div class="flex items-center justify-between text-xs mb-2 gap-2">
                                <span class="font-semibold text-[#0F172A]" x-text="k.nama"></span>
                                <div class="text-slate-600 shrink-0">
                                    <span class="font-bold text-[#0F172A]" x-text="k.terpakai"></span> / <span x-text="k.kuota"></span>
                                    <span class="text-slate-500 ml-1" x-text="'(Sisa ' + k.sisa + ')'"></span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full transition-all duration-300"
                                     :class="k.status_color === 'red' ? 'bg-[#0F172A]' : (k.status_color === 'yellow' ? 'bg-[#0284C7]' : 'bg-[#059669]')"
                                     :style="'width: ' + k.persentase + '%'"></div>
                            </div>
                        </div>
                    </template>

                    @foreach($kuotaRingkasan as $k)
                        <div x-show="!summaryInitialized" class="p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200">
                            <div class="flex items-center justify-between text-xs mb-2 gap-2">
                                <span class="font-semibold text-[#0F172A]">{{ $k->nama }}</span>
                                <div class="text-slate-600 shrink-0">
                                    <span class="font-bold text-[#0F172A]">{{ $k->terpakai }}</span> / <span>{{ $k->kuota }}</span>
                                    <span class="text-slate-500 ml-1">(Sisa {{ $k->sisa }})</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full {{ $k->status_color === 'red' ? 'bg-[#0F172A]' : ($k->status_color === 'yellow' ? 'bg-[#0284C7]' : 'bg-[#059669]') }}"
                                     style="width: {{ $k->persentase }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500">
                Data kuota disinkronkan otomatis dari peserta magang berstatus aktif.
            </div>
        </div>

    </div>

    {{-- Tabel User & Toolbar --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">

        {{-- Toolbar Filter & Pencarian --}}
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            <div class="text-sm text-slate-600 font-medium">
                Total {{ $users->total() }} mahasiswa terdaftar.
            </div>

            <form method="GET" action="{{ route('superuser.users.index') }}" class="flex flex-wrap items-center gap-2.5">
                {{-- Filter Tim --}}
                <select name="tim_id" onchange="this.form.submit()"
                        class="text-sm bg-white border border-slate-200 rounded-xl text-[#0F172A] py-2 pl-3 pr-8 focus:outline-none focus:ring-2 focus:ring-[#0284C7] font-medium">
                    <option value="">Semua Tim</option>
                    <option value="unassigned" {{ request('tim_id') === 'unassigned' ? 'selected' : '' }}>Belum Dialokasikan</option>
                    @foreach($daftarTim as $tim)
                        <option value="{{ $tim->id }}" {{ request('tim_id') == $tim->id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                    @endforeach
                </select>

                {{-- Filter Status Magang --}}
                <select name="status" onchange="this.form.submit()"
                        class="text-sm bg-white border border-slate-200 rounded-xl text-[#0F172A] py-2 pl-3 pr-8 focus:outline-none focus:ring-2 focus:ring-[#0284C7] font-medium">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="no_magang" {{ request('status') === 'no_magang' ? 'selected' : '' }}>Belum Ada Magang</option>
                </select>

                {{-- Search Box --}}
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama, email, kampus..."
                       class="w-full sm:w-56 px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl text-[#0F172A] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0284C7]">

                @if(request('search') || request('tim_id') || request('status'))
                    <a href="{{ route('superuser.users.index') }}" class="text-sm font-medium text-[#0284C7] hover:underline px-1">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Tabel Ringan User --}}
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Mahasiswa</th>
                        <th class="py-3.5 px-4">Universitas</th>
                        <th class="py-3.5 px-4">Rumpun Jurusan</th>
                        <th class="py-3.5 px-4">Tim Kerja</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4">Periode Magang</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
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
                        <tr class="hover:bg-[#F8FAFC] transition-colors"
                            id="row-user-{{ $user->id }}"
                            @mouseenter="prefetch({{ $user->id }})">

                            <td class="py-3.5 px-4">
                                <button type="button"
                                        @click="openModal({{ $user->id }})"
                                        class="text-left group focus:outline-none">
                                    <div class="font-semibold text-[#0F172A] group-hover:text-[#0284C7] transition-colors">
                                        {{ $user->name }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $user->email }}
                                    </div>
                                </button>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-700 truncate max-w-[200px]" title="{{ $profile?->universitas }}">
                                    {{ $profile?->universitas ?: '-' }}
                                </div>
                            </td>

                            <td class="py-3.5 px-4" id="cell-jurusan-{{ $user->id }}">
                                <div class="font-medium text-slate-700" id="badge-jurusan-{{ $user->id }}">
                                    {{ $profile?->rumpunJurusan?->nama ?? ($profile?->jurusan ?: '-') }}
                                </div>
                                @if($profile?->program_studi && $profile->program_studi !== ($profile->rumpunJurusan?->nama ?? ''))
                                    <div class="text-xs text-slate-500">
                                        Prodi: {{ $profile->program_studi }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4" id="cell-tim-{{ $user->id }}">
                                @if($magang && $magang->tim)
                                    <span id="badge-tim-{{ $user->id }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#F0F9FF] text-[#0284C7]">
                                        {{ $magang->tim->nama }}
                                    </span>
                                @else
                                    <span id="badge-tim-{{ $user->id }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                        Belum dialokasikan
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($isActive)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">
                                        Aktif
                                    </span>
                                @elseif($isCompleted)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                        Selesai
                                    </span>
                                @elseif($magang)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[#F0F9FF] text-[#0284C7]">
                                        {{ $magang->status instanceof \App\Enums\StatusMagang ? $magang->status->label() : ucfirst($rawStatus) }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-slate-600">
                                @if($magang && $magang->tanggal_mulai && $magang->tanggal_selesai)
                                    <div class="font-medium text-[#0F172A]">{{ $magang->tanggal_mulai->translatedFormat('d M Y') }}</div>
                                    <div class="text-slate-500">s/d {{ $magang->tanggal_selesai->translatedFormat('d M Y') }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <button type="button"
                                        @click="openModal({{ $user->id }})"
                                        @mouseenter="prefetch({{ $user->id }})"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#0284C7] text-white hover:bg-[#0369A1] text-xs font-semibold transition">
                                    Edit
                                </button>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500 text-sm">
                                Tidak ada data peserta magang yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Pagination --}}
        <div class="p-4 sm:p-5 border-t border-slate-100 bg-[#F8FAFC] flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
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
        
        <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]"
             @click.outside="closeModal()"
             x-trap="modalOpen">

            {{-- Modal Header --}}
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-medium text-[#0284C7]">
                        Data Peserta &amp; Alokasi Penempatan
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A] truncate" x-text="userData?.name || 'Memuat Data Peserta...'"></h2>
                </div>
                <button type="button"
                        @click="closeModal()"
                        class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 text-xs font-medium transition shrink-0">
                    Tutup
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-5 sm:p-6 overflow-y-auto space-y-6">

                {{-- Alert Error jika ada --}}
                <div x-show="errorMessage" class="p-3.5 bg-[#F8FAFC] border border-slate-300 border-l-4 border-l-[#0F172A] text-[#0F172A] rounded-xl text-sm font-medium">
                    <span x-text="errorMessage"></span>
                </div>

                {{-- Loading Skeleton State --}}
                <div x-show="loading" class="space-y-4 animate-pulse">
                    <div class="h-6 bg-slate-200 rounded-md w-3/4"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="h-12 bg-slate-100 rounded-xl"></div>
                        <div class="h-12 bg-slate-100 rounded-xl"></div>
                        <div class="h-12 bg-slate-100 rounded-xl"></div>
                        <div class="h-12 bg-slate-100 rounded-xl"></div>
                    </div>
                    <div class="h-20 bg-slate-100 rounded-xl"></div>
                </div>

                {{-- Konten Utama (Muncul saat !loading) --}}
                <div x-show="!loading && userData" class="space-y-6">

                    {{-- 1. BAGIAN ATAS: Profil User (Read-Only) --}}
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Mahasiswa &amp; Magang</span>
                            <div class="h-px bg-slate-100 flex-1"></div>
                        </div>

                        {{-- User Bio Badge & Pasfoto --}}
                        <div class="flex items-start gap-4 p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200 mb-4">
                            <template x-if="userData?.profile?.link_pasfoto">
                                <a :href="userData.profile.link_pasfoto" target="_blank" rel="noopener noreferrer" title="Lihat Foto Asli">
                                    <img :src="userData.profile.link_pasfoto" alt="Pasfoto" class="w-14 h-14 rounded-xl object-cover border border-slate-200 hover:opacity-80 transition" />
                                </a>
                            </template>
                            <template x-if="!userData?.profile?.link_pasfoto">
                                <div class="w-14 h-14 rounded-xl bg-[#0284C7] text-white font-bold flex items-center justify-center text-base">
                                    <span x-text="userData?.name ? userData.name.substring(0, 2).toUpperCase() : 'M'"></span>
                                </div>
                            </template>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-base font-bold text-[#0F172A] truncate" x-text="userData?.name"></h3>
                                <div class="text-sm text-slate-600 truncate" x-text="userData?.email"></div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-2" x-show="userData?.profile?.jenis_kelamin">
                                    <span class="px-2.5 py-0.5 rounded-lg text-xs bg-white border border-slate-200 text-slate-700"
                                          x-text="'Gender: ' + (userData?.profile?.jenis_kelamin || '-')"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Rincian Profil --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div class="p-3.5 rounded-xl bg-white border border-slate-200">
                                <span class="text-xs text-slate-500 block">Universitas &amp; Prodi</span>
                                <div class="font-semibold text-[#0F172A] mt-0.5" x-text="userData?.profile?.universitas || '-'"></div>
                                <div class="text-slate-600 text-xs mt-0.5" x-text="'Prodi: ' + (userData?.profile?.program_studi || '-')"></div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-white border border-slate-200">
                                <span class="text-xs text-slate-500 block">Kontak &amp; Media Sosial</span>
                                <div class="font-semibold text-[#0F172A] mt-0.5" x-text="userData?.profile?.no_hp || '-'"></div>
                                <div class="text-slate-600 text-xs mt-0.5" x-text="'IG: ' + (userData?.profile?.username_ig || '-')"></div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-white border border-slate-200">
                                <span class="text-xs text-slate-500 block">Dosen Pembimbing</span>
                                <div class="font-semibold text-[#0F172A] mt-0.5" x-text="userData?.profile?.nama_dosen_pembimbing || '-'"></div>
                                <div class="text-slate-600 text-xs mt-0.5" x-text="'No HP: ' + (userData?.profile?.no_hp_dosen_pembimbing || '-')"></div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-white border border-slate-200">
                                <span class="text-xs text-slate-500 block">BPJS &amp; Asuransi Kegiatan</span>
                                <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium"
                                          :class="userData?.profile?.punya_bpjs ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-slate-100 text-slate-600'">
                                        <span x-text="userData?.profile?.punya_bpjs ? 'BPJS: Ada' : 'BPJS: Tidak Ada'"></span>
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium"
                                          :class="userData?.profile?.asuransi_kegiatan ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-slate-100 text-slate-600'">
                                        <span x-text="userData?.profile?.asuransi_kegiatan ? 'Asuransi: Ada' : 'Asuransi: -'"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="sm:col-span-2 p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200">
                                <span class="text-xs text-slate-500 block">Periode &amp; Status Magang</span>
                                <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
                                    <div class="font-semibold text-[#0F172A] text-sm" x-text="userData?.magang?.periode || 'Belum terdaftar periode magang'"></div>
                                    <template x-if="userData?.magang">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                              :class="userData.magang.status_color === 'emerald' ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-slate-200 text-slate-700'"
                                              x-text="userData.magang.status_label"></span>
                                    </template>
                                </div>
                                <div class="text-xs text-slate-500 mt-1" x-text="'No. Surat: ' + (userData?.magang?.no_surat || '-')"></div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. BAGIAN BAWAH: Form Edit Alokasi Tim --}}
                    <div class="pt-1">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-xs font-semibold uppercase tracking-wider theme-text">Form Alokasi Tim</span>
                            <div class="h-px bg-slate-200 flex-1"></div>
                        </div>

                        <div class="theme-soft border theme-border-soft rounded-2xl p-4 sm:p-5">

                            {{-- Dropdown Tim --}}
                            <div>
                                <label for="form-tim" class="block text-sm font-semibold text-[#0F172A] mb-1.5">
                                    Tim Penempatan Utama
                                </label>
                                <select id="form-tim"
                                        x-model="formData.tim_id"
                                        class="w-full text-sm bg-white border border-slate-300 rounded-xl text-[#0F172A] py-2.5 px-3.5 font-medium">
                                    <option value="">-- Belum Dialokasikan --</option>
                                    @foreach($daftarTim as $tim)
                                        <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-slate-600 mt-2">
                                    Nama tim langsung ditampilkan di profil akun mahasiswa dan menjadi unit kerja presensi.
                                </p>
                                <template x-if="errors?.tim_id">
                                    <p class="text-xs text-[#0F172A] mt-1.5 font-semibold" x-text="errors.tim_id[0]"></p>
                                </template>
                            </div>

                        </div>
                    </div>

                </div>

            </div>

            {{-- Modal Footer --}}
            <div class="px-5 sm:px-6 py-4 border-t border-slate-100 bg-[#F8FAFC] flex items-center justify-between">
                <button type="button"
                        @click="closeModal()"
                        class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium transition">
                    Tutup
                </button>

                <button type="button"
                        @click="saveModal()"
                        :disabled="saving || loading || !userData"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0284C7] text-white hover:bg-[#0369A1] disabled:opacity-50 text-sm font-semibold transition">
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
                        timBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold theme-soft';
                        timBadge.innerHTML = `<span>${this.escapeHtml(response.row.tim_nama)}</span>`;
                    } else {
                        timBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600';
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
