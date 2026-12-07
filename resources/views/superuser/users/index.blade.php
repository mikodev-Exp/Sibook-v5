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
                Atur penempatan peserta magang ke masing-masing tim kerja BPS Kota Surabaya.
            </p>
        </div>

        <div class="theme-soft border theme-border-soft rounded-2xl px-5 py-3.5 text-left md:text-right shrink-0">
            <span class="text-xs font-medium block">Peserta Magang Aktif</span>
            <span class="text-2xl font-bold text-[#0F172A]" id="summary-total-aktif" x-text="summary.total_aktif">{{ $totalPesertaAktif }}</span>
            <span class="text-xs text-slate-600">Mahasiswa</span>
        </div>
    </div>

    {{-- Kartu Ringkasan Alokasi Tim --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <h2 class="text-sm sm:text-base font-semibold text-[#0F172A]">Alokasi Tim Kerja</h2>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#059669]">Aktif</span>
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="text-slate-500 font-medium">Belum dialokasikan:</span>
                <span class="font-semibold px-2.5 py-0.5 rounded-full"
                      :class="summary.unassigned_count > 0 ? 'theme-soft' : 'bg-[#ECFDF5] text-[#059669]'"
                      x-text="summary.unassigned_count + ' Peserta'">
                    {{ $unassignedCount }} Peserta
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-4">
            <template x-for="tim in summary.tim_counts" :key="tim.id">
                <div class="flex items-center justify-between p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-sm">
                    <span class="font-medium text-slate-700 truncate mr-2" x-text="tim.nama"></span>
                    <span class="font-bold theme-text shrink-0 tabular-nums" x-text="tim.count + ' org'"></span>
                </div>
            </template>
            @foreach($timCounts as $t)
                <div x-show="!summaryInitialized" class="flex items-center justify-between p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-sm">
                    <span class="font-medium text-slate-700 truncate mr-2">{{ $t['nama'] }}</span>
                    <span class="font-bold theme-text shrink-0 tabular-nums">{{ $t['count'] }} org</span>
                </div>
            @endforeach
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
                                    <div id="name-user-{{ $user->id }}" class="font-semibold text-[#0F172A] group-hover:text-[#0284C7] transition-colors">
                                        {{ $user->name }}
                                    </div>
                                    <div id="email-user-{{ $user->id }}" class="text-xs text-slate-500">
                                        {{ $user->email }}
                                    </div>
                                </button>
                            </td>

                            <td class="py-3.5 px-4">
                                <div id="univ-user-{{ $user->id }}" class="font-medium text-slate-700 truncate max-w-[200px]" title="{{ $profile?->universitas }}">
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

                            <td class="py-3.5 px-4 text-center whitespace-nowrap" id="cell-status-{{ $user->id }}">
                                @if($isActive)
                                    <span id="badge-status-{{ $user->id }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">
                                        Aktif
                                    </span>
                                @elseif($isCompleted)
                                    <span id="badge-status-{{ $user->id }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                        Selesai
                                    </span>
                                @elseif($magang)
                                    <span id="badge-status-{{ $user->id }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[#F0F9FF] text-[#0284C7]">
                                        {{ $magang->status instanceof \App\Enums\StatusMagang ? $magang->status->label() : ucfirst($rawStatus) }}
                                    </span>
                                @else
                                    <span id="badge-status-{{ $user->id }}" class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-slate-600" id="cell-periode-{{ $user->id }}">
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

    {{-- Toast sukses --}}
    <div x-show="toastMessage"
         x-cloak
         x-transition
         class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl bg-[#059669] text-white text-sm font-semibold border border-emerald-700">
        <span x-text="toastMessage"></span>
    </div>

    {{-- MODAL POPUP: Detail & Edit Data Mahasiswa, Pendaftaran, Profil, dan Masa Magang --}}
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
        
        <div class="relative w-full max-w-3xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]"
             @click.outside="closeModal()"
             x-trap="modalOpen">

            {{-- Modal Header --}}
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-medium text-[#0284C7]">
                        Detail &amp; Edit Data Mahasiswa
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A] truncate" x-text="userData?.name || 'Memuat Data Peserta...'"></h2>
                </div>
                <button type="button"
                        @click="closeModal()"
                        class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 text-xs font-medium transition shrink-0">
                    Tutup
                </button>
            </div>

            {{-- Tab Navigation --}}
            <div x-show="!loading && userData" class="px-5 sm:px-6 pt-3 pb-2 border-b border-slate-100 bg-white flex flex-wrap gap-2">
                <button type="button"
                        @click="activeTab = 'profil'"
                        :class="activeTab === 'profil' ? 'theme-btn-primary' : 'bg-[#F8FAFC] text-slate-600 border border-slate-200 hover:bg-slate-100'"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold transition">
                    Profil Mahasiswa
                </button>
                <button type="button"
                        @click="activeTab = 'pendaftaran'"
                        :class="activeTab === 'pendaftaran' ? 'theme-btn-primary' : 'bg-[#F8FAFC] text-slate-600 border border-slate-200 hover:bg-slate-100'"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold transition">
                    Data Pendaftaran
                </button>
                <button type="button"
                        @click="activeTab = 'magang'"
                        :class="activeTab === 'magang' ? 'theme-btn-primary' : 'bg-[#F8FAFC] text-slate-600 border border-slate-200 hover:bg-slate-100'"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold transition">
                    Masa Magang &amp; Tim
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-5 sm:p-6 overflow-y-auto space-y-5">

                {{-- Alert Error jika ada --}}
                <div x-show="errorMessage" class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium">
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
                <div x-show="!loading && userData" class="space-y-5">

                    {{-- Ringkasan Bio Singkat --}}
                    <div class="flex items-center gap-4 p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-200">
                        <template x-if="formData.link_pasfoto">
                            <a :href="formData.link_pasfoto" target="_blank" rel="noopener noreferrer" title="Lihat Foto Asli">
                                <img :src="formData.link_pasfoto" alt="Pasfoto" class="w-12 h-12 rounded-xl object-cover border border-slate-200" />
                            </a>
                        </template>
                        <template x-if="!formData.link_pasfoto">
                            <div class="w-12 h-12 rounded-xl bg-[#0284C7] text-white font-bold flex items-center justify-center text-sm shrink-0">
                                <span x-text="formData.name ? formData.name.substring(0, 2).toUpperCase() : 'M'"></span>
                            </div>
                        </template>
                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-sm text-[#0F172A] truncate" x-text="formData.name || '-'"></div>
                            <div class="text-xs text-slate-500 truncate" x-text="(formData.universitas || '-') + ' • ' + (formData.email || '-')"></div>
                        </div>
                        <template x-if="userData?.magang">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0"
                                  :class="userData.magang.status_color === 'emerald' ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-slate-200 text-slate-700'"
                                  x-text="userData.magang.status_label"></span>
                        </template>
                    </div>

                    {{-- TAB 1: EDIT PROFIL MAHASISWA & AKUN --}}
                    <div x-show="activeTab === 'profil'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Nama Lengkap *</label>
                            <input type="text" x-model="formData.name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                            <template x-if="errors?.name"><p class="text-rose-600 mt-1" x-text="errors.name[0]"></p></template>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Email *</label>
                            <input type="email" x-model="formData.email" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                            <template x-if="errors?.email"><p class="text-rose-600 mt-1" x-text="errors.email[0]"></p></template>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Universitas / Instansi</label>
                            <input type="text" x-model="formData.universitas" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Program Studi</label>
                            <input type="text" x-model="formData.program_studi" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Rumpun Jurusan</label>
                            <select x-model="formData.jurusan_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                <option value="">-- Pilih Rumpun Jurusan --</option>
                                @foreach($daftarJurusan as $jurusan)
                                    <option value="{{ $jurusan->id }}">{{ $jurusan->nama }}</option>
                                @endforeach
                            </select>
                            <template x-if="errors?.jurusan_id"><p class="text-rose-600 mt-1" x-text="errors.jurusan_id[0]"></p></template>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Jenis Kelamin</label>
                            <select x-model="formData.jenis_kelamin" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                <option value="">-- Pilih --</option>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Tanggal Lahir</label>
                            <input type="date" x-model="formData.tanggal_lahir" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                            <template x-if="errors?.tanggal_lahir"><p class="text-rose-600 mt-1" x-text="errors.tanggal_lahir[0]"></p></template>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">No. HP / WhatsApp</label>
                            <input type="text" x-model="formData.no_hp" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Username Instagram</label>
                            <input type="text" x-model="formData.username_ig" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Perangkat (Device)</label>
                            <input type="text" x-model="formData.device" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">Nama Dosen Pembimbing</label>
                            <input type="text" x-model="formData.nama_dosen_pembimbing" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div>
                            <label class="block font-semibold text-[#0F172A] mb-1">No. HP Dosen Pembimbing</label>
                            <input type="text" x-model="formData.no_hp_dosen_pembimbing" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-[#0F172A] mb-1">Link Pasfoto</label>
                            <input type="url" x-model="formData.link_pasfoto" placeholder="https://..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                            <template x-if="errors?.link_pasfoto"><p class="text-rose-600 mt-1" x-text="errors.link_pasfoto[0]"></p></template>
                        </div>

                        <div class="sm:col-span-2 p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 space-y-3">
                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1.5">Asuransi Kesehatan</label>
                                <div class="flex flex-wrap gap-4">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="radio" value="ya" x-model="formData.memiliki_asuransi" class="text-[#0284C7]">
                                        <span>Memiliki asuransi kesehatan</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="radio" value="tidak" x-model="formData.memiliki_asuransi" class="text-[#0284C7]">
                                        <span>Tidak memiliki asuransi kesehatan</span>
                                    </label>
                                </div>
                            </div>
                            <div x-show="formData.memiliki_asuransi === 'ya'">
                                <label class="block font-semibold text-[#0F172A] mb-1">Link Bukti Asuransi Kesehatan *</label>
                                <input type="url" x-model="formData.link_bukti_asuransi" placeholder="https://drive.google.com/..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                <template x-if="errors?.link_bukti_asuransi"><p class="text-rose-600 mt-1" x-text="errors.link_bukti_asuransi[0]"></p></template>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: EDIT DATA PENDAFTARAN MAGANG --}}
                    <div x-show="activeTab === 'pendaftaran'" class="space-y-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-slate-600 leading-relaxed">
                            Perbaiki data permohonan pendaftaran magang mahasiswa apabila terdapat kesalahan input tanggal rencana, status permohonan, atau tautan berkas.
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Tanggal Mulai Rencana</label>
                                <input type="date" x-model="formData.tanggal_mulai_rencana" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                                <template x-if="errors?.tanggal_mulai_rencana"><p class="text-rose-600 mt-1" x-text="errors.tanggal_mulai_rencana[0]"></p></template>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Tanggal Selesai Rencana</label>
                                <input type="date" x-model="formData.tanggal_selesai_rencana" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                                <template x-if="errors?.tanggal_selesai_rencana"><p class="text-rose-600 mt-1" x-text="errors.tanggal_selesai_rencana[0]"></p></template>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Status Permohonan Pendaftaran</label>
                                <select x-model="formData.permohonan_status" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="draft">Draft</option>
                                    <option value="submitted">Menunggu Review Admin</option>
                                    <option value="reviewed_by_admin">Ditinjau Super Admin</option>
                                    <option value="approved">Disetujui</option>
                                    <option value="rejected">Ditolak</option>
                                    <option value="cancelled">Dibatalkan</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Konversi SKS</label>
                                <select x-model="formData.status_konversi" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                    <option value="1">Ya (Konversi SKS)</option>
                                    <option value="0">Tidak (Mandiri)</option>
                                </select>
                                <template x-if="errors?.status_konversi"><p class="text-rose-600 mt-1" x-text="errors.status_konversi[0]"></p></template>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-[#0F172A] mb-1">Tautan Berkas Pendaftaran</label>
                                <input type="text" x-model="formData.link_berkas" placeholder="https://drive.google.com/..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-[#0F172A] mb-1">Catatan Super Admin</label>
                                <textarea rows="2" x-model="formData.catatan_superuser" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] resize-none"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 3: EDIT MASA MAGANG & ALOKASI TIM --}}
                    <div x-show="activeTab === 'magang'" class="space-y-4 text-xs">
                        <div class="p-3.5 rounded-xl theme-soft border theme-border-soft leading-relaxed">
                            Ubah tanggal mulai dan tanggal selesai masa magang, status keaktifan, nomor surat, maupun penempatan tim kerja mahasiswa.
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Tanggal Mulai Masa Magang</label>
                                <input type="date" x-model="formData.magang_tanggal_mulai" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                                <template x-if="errors?.magang_tanggal_mulai"><p class="text-rose-600 mt-1" x-text="errors.magang_tanggal_mulai[0]"></p></template>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Tanggal Selesai Masa Magang</label>
                                <input type="date" x-model="formData.magang_tanggal_selesai" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A]">
                                <template x-if="errors?.magang_tanggal_selesai"><p class="text-rose-600 mt-1" x-text="errors.magang_tanggal_selesai[0]"></p></template>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#0F172A] mb-1">Status Keaktifan Magang</label>
                                <select x-model="formData.magang_status" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="active">Aktif</option>
                                    <option value="completed">Selesai (Nonaktif)</option>
                                    <option value="terminated">Dihentikan</option>
                                </select>
                            </div>

                            <div>
                                <label for="form-tim" class="block font-semibold text-[#0F172A] mb-1">Tim Penempatan Utama</label>
                                <select id="form-tim" x-model="formData.tim_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                    <option value="">-- Belum Dialokasikan --</option>
                                    @foreach($daftarTim as $tim)
                                        <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                                    @endforeach
                                </select>
                                <template x-if="errors?.tim_id"><p class="text-rose-600 mt-1" x-text="errors.tim_id[0]"></p></template>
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
        activeTab: 'profil',
        activeUserId: null,
        loading: false,
        saving: false,
        errorMessage: '',
        toastMessage: '',
        errors: {},
        userData: null,
        formData: {
            name: '',
            email: '',
            universitas: '',
            program_studi: '',
            jurusan_id: '',
            jenis_kelamin: '',
            tanggal_lahir: '',
            no_hp: '',
            nama_dosen_pembimbing: '',
            no_hp_dosen_pembimbing: '',
            username_ig: '',
            status_konversi: '',
            device: '',
            link_pasfoto: '',
            memiliki_asuransi: 'tidak',
            link_bukti_asuransi: '',
            tanggal_mulai_rencana: '',
            tanggal_selesai_rencana: '',
            permohonan_status: '',
            catatan_superuser: '',
            link_berkas: '',
            tim_id: '',
            magang_tanggal_mulai: '',
            magang_tanggal_selesai: '',
            magang_status: '',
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

        populateForm(data) {
            const p = data.profile || {};
            const pm = data.permohonan || {};
            const m = data.magang || {};

            this.formData = {
                name: data.name || '',
                email: data.email || '',
                universitas: p.universitas || '',
                program_studi: p.program_studi || '',
                jurusan_id: p.jurusan_id ? String(p.jurusan_id) : '',
                jenis_kelamin: p.jenis_kelamin || '',
                tanggal_lahir: p.tanggal_lahir_iso || '',
                no_hp: p.no_hp || '',
                nama_dosen_pembimbing: p.nama_dosen_pembimbing || '',
                no_hp_dosen_pembimbing: p.no_hp_dosen_pembimbing || '',
                username_ig: p.username_ig || '',
                status_konversi: (p.status_konversi === '1' || p.status_konversi === 1 || p.status_konversi === true) ? '1' : '0',
                device: p.device || '',
                link_pasfoto: p.link_pasfoto || '',
                memiliki_asuransi: p.asuransi_pilihan || 'tidak',
                link_bukti_asuransi: p.link_bukti_asuransi || '',
                tanggal_mulai_rencana: pm.tanggal_mulai_rencana || '',
                tanggal_selesai_rencana: pm.tanggal_selesai_rencana || '',
                permohonan_status: pm.status || '',
                catatan_superuser: pm.catatan_superuser || '',
                link_berkas: pm.link_berkas || '',
                tim_id: m.tim_id ? String(m.tim_id) : '',
                magang_tanggal_mulai: m.tanggal_mulai_iso || '',
                magang_tanggal_selesai: m.tanggal_selesai_iso || '',
                magang_status: m.status || '',
            };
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
            this.activeTab = 'profil';
            this.modalOpen = true;
            this.errorMessage = '';
            this.errors = {};

            // Jika sudah ada di cache, gunakan langsung tanpa delay
            if (this.cache[userId]) {
                this.userData = this.cache[userId];
                this.populateForm(this.userData);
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
                this.populateForm(data);
                this.loading = false;
            })
            .catch(err => {
                this.errorMessage = err.message;
                this.loading = false;
            });
        },

        // Simpan seluruh perubahan via PATCH JSON tanpa reload halaman
        saveModal() {
            if (!this.activeUserId || this.saving) return;

            this.saving = true;
            this.errorMessage = '';
            this.errors = {};

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const payload = {
                name: this.formData.name,
                email: this.formData.email,
                universitas: this.formData.universitas || null,
                program_studi: this.formData.program_studi || null,
                jurusan_id: this.formData.jurusan_id ? parseInt(this.formData.jurusan_id) : null,
                jenis_kelamin: this.formData.jenis_kelamin || null,
                tanggal_lahir: this.formData.tanggal_lahir || null,
                no_hp: this.formData.no_hp || null,
                nama_dosen_pembimbing: this.formData.nama_dosen_pembimbing || null,
                no_hp_dosen_pembimbing: this.formData.no_hp_dosen_pembimbing || null,
                username_ig: this.formData.username_ig || null,
                status_konversi: (this.formData.status_konversi === '1' || this.formData.status_konversi === '0') ? this.formData.status_konversi : null,
                device: this.formData.device || null,
                link_pasfoto: this.formData.link_pasfoto || null,
                memiliki_asuransi: this.formData.memiliki_asuransi || 'tidak',
                link_bukti_asuransi: this.formData.memiliki_asuransi === 'ya' ? (this.formData.link_bukti_asuransi || null) : null,
                tanggal_mulai_rencana: this.formData.tanggal_mulai_rencana || null,
                tanggal_selesai_rencana: this.formData.tanggal_selesai_rencana || null,
                permohonan_status: this.formData.permohonan_status || null,
                catatan_superuser: this.formData.catatan_superuser || null,
                link_berkas: this.formData.link_berkas || null,
                tim_id: this.formData.tim_id ? parseInt(this.formData.tim_id) : null,
                magang_tanggal_mulai: this.formData.magang_tanggal_mulai || null,
                magang_tanggal_selesai: this.formData.magang_tanggal_selesai || null,
                magang_status: this.formData.magang_status || null,
            };

            fetch(`/superuser/users/${this.activeUserId}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    if (res.status === 422 && data.errors) {
                        this.errors = data.errors;
                        const firstKey = Object.keys(data.errors)[0] || '';
                        if (['tanggal_mulai_rencana', 'tanggal_selesai_rencana', 'permohonan_status', 'link_berkas', 'catatan_superuser'].includes(firstKey)) {
                            this.activeTab = 'pendaftaran';
                        } else if (['magang_tanggal_mulai', 'magang_tanggal_selesai', 'magang_status', 'tim_id'].includes(firstKey)) {
                            this.activeTab = 'magang';
                        } else {
                            this.activeTab = 'profil';
                        }
                        throw new Error(data.message || 'Harap periksa kembali isian form.');
                    }
                    throw new Error(data.message || 'Terjadi kesalahan saat menyimpan data.');
                }
                return data;
            })
            .then(response => {
                // Perbarui cache lokal user ini
                if (response.user) {
                    this.cache[this.activeUserId] = response.user;
                }

                // Update DOM baris tabel secara dinamis
                const r = response.row || {};
                const nameEl = document.getElementById(`name-user-${this.activeUserId}`);
                if (nameEl && r.name) nameEl.textContent = r.name;

                const emailEl = document.getElementById(`email-user-${this.activeUserId}`);
                if (emailEl && r.email) emailEl.textContent = r.email;

                const univEl = document.getElementById(`univ-user-${this.activeUserId}`);
                if (univEl) univEl.textContent = r.universitas || '-';

                const timBadge = document.getElementById(`badge-tim-${this.activeUserId}`);
                if (timBadge) {
                    if (r.tim_id) {
                        timBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold theme-soft';
                        timBadge.innerHTML = `<span>${this.escapeHtml(r.tim_nama)}</span>`;
                    } else {
                        timBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600';
                        timBadge.innerHTML = `<span>Belum dialokasikan</span>`;
                    }
                }

                const jurusanBadge = document.getElementById(`badge-jurusan-${this.activeUserId}`);
                if (jurusanBadge) {
                    jurusanBadge.textContent = r.jurusan_nama || '-';
                }

                const cellStatus = document.getElementById(`cell-status-${this.activeUserId}`);
                if (cellStatus) {
                    if (r.status_color === 'emerald') {
                        cellStatus.innerHTML = `<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">${this.escapeHtml(r.status_label)}</span>`;
                    } else if (r.status_label && r.status_label !== '-') {
                        cellStatus.innerHTML = `<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">${this.escapeHtml(r.status_label)}</span>`;
                    }
                }

                const cellPeriode = document.getElementById(`cell-periode-${this.activeUserId}`);
                if (cellPeriode) {
                    if (r.tanggal_mulai && r.tanggal_mulai !== '-' && r.tanggal_selesai && r.tanggal_selesai !== '-') {
                        cellPeriode.innerHTML = `<div class="font-medium text-[#0F172A]">${this.escapeHtml(r.tanggal_mulai)}</div><div class="text-slate-500">s/d ${this.escapeHtml(r.tanggal_selesai)}</div>`;
                    } else {
                        cellPeriode.innerHTML = `<span class="text-slate-400">-</span>`;
                    }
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
                this.toastMessage = response.message || 'Perubahan data berhasil disimpan.';
                setTimeout(() => { this.toastMessage = ''; }, 3500);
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
