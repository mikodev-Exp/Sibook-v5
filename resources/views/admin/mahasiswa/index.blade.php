@extends('layouts.role', ['role' => 'admin'])

@section('title', 'Manajemen Mahasiswa Magang')

@section('content')
<div class="max-w-6xl mx-auto space-y-8">

    <!-- ========================================== -->
    <!-- BAGIAN ATAS: DAFTAR MAHASISWA MAGANG       -->
    <!-- ========================================== -->
    <div x-data="mahasiswaManagement()" class="space-y-6">
        {{-- Breadcrumbs --}}
        <nav class="flex items-center gap-2 text-xs text-gray-500 font-medium">
            <span>Mahasiswa Magang</span>
            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="text-gray-400">Daftar Aktif</span>
        </nav>

        {{-- Judul Halaman --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h1 class="text-2xl lg:text-3xl font-extrabold text-gray-900 tracking-tight">
                Mahasiswa Magang
            </h1>
        </div>

        {{-- Card Tabel Utama --}}
        <div id="mahasiswa-table-container"
             data-async-container
             @click="SiBookAsync.handleClick($event, 'mahasiswa-table-container')"
             class="bg-white rounded-2xl border border-gray-150 shadow-[0_1px_3px_rgba(0,0,0,0.02)] overflow-hidden flex flex-col min-h-[580px] lg:min-h-[calc(100vh-220px)]">
            
            {{-- Toolbar Atas (Search) --}}
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-3 border-b border-gray-100">
                <div class="text-xs text-gray-500 font-medium">
                    Daftar mahasiswa magang yang terdaftar aktif di BPS Kota Surabaya.
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <a href="{{ route('admin.mahasiswa.export', request()->all()) }}"
                       class="no-async inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#059669] hover:opacity-90 text-white rounded-xl text-xs font-semibold transition flex-shrink-0">
                        <span>Export Rekap (.xlsx)</span>
                    </a>

                    <form method="GET" action="{{ route('admin.mahasiswa.index') }}" 
                          @submit.prevent="SiBookAsync.handleFormSubmit($event, 'mahasiswa-table-container')"
                          class="relative flex-1 sm:w-72">
                        <input type="text" 
                               name="search" 
                               value="{{ request('search') }}"
                               @input.debounce.300ms="SiBookAsync.handleSearch($event, 'mahasiswa-table-container')"
                               placeholder="Cari nama, universitas..." 
                               class="w-full px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-xl text-[#0F172A] placeholder-slate-400 transition">
                    </form>
                </div>
            </div>

            {{-- Tabel Mahasiswa --}}
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[13px] font-semibold text-gray-700 bg-white">
                            <th class="py-3.5 pl-6 pr-3">Mahasiswa</th>
                            <th class="py-3.5 px-3">Universitas & Program Studi</th>
                            <th class="py-3.5 px-3">Kontak</th>
                            <th class="py-3.5 px-3">Periode Magang</th>
                            <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 text-[13px] text-gray-800">
                        @forelse($mahasiswas as $mhs)
                            @php
                                $profile = $mhs->mahasiswaProfile;
                                $magang = $mhs->magang;
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                {{-- Info Nama --}}
                                <td class="py-4 pl-6 pr-3">
                                    <div class="font-semibold text-gray-900">{{ $mhs->name }}</div>
                                </td>

                                {{-- Universitas & Prodi --}}
                                <td class="py-4 px-3">
                                    <div class="font-medium text-gray-800">{{ $profile->universitas ?? '-' }}</div>
                                    <div class="text-xs text-gray-500">{{ $profile->program_studi ?? ($profile->jurusan ?? '-') }}</div>
                                </td>

                                {{-- Kontak --}}
                                <td class="py-4 px-3 text-gray-600">
                                    <div>{{ $mhs->email }}</div>
                                    <div class="text-xs text-gray-400">{{ $profile->no_hp ?? '-' }}</div>
                                </td>

                                {{-- Periode & Status --}}
                                <td class="py-4 px-3 whitespace-nowrap">
                                    @if($magang)
                                        @php
                                            $mulai = $magang->tanggal_mulai;
                                            $selesai = $magang->tanggal_selesai;
                                            $isExpired = today()->gt($selesai) || $magang->status === \App\Enums\StatusMagang::Completed;
                                            $isNotStarted = today()->lt($mulai);
                                            $isActive = !$isExpired && !$isNotStarted && $magang->status === \App\Enums\StatusMagang::Active;
                                        @endphp
                                        <div class="text-xs font-semibold text-gray-800">
                                            {{ $mulai->format('d/m/Y') }} – {{ $selesai->format('d/m/Y') }}
                                        </div>
                                        <div class="mt-1">
                                            @if($isActive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Aktif
                                                </span>
                                            @elseif($isNotStarted)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Belum Mulai
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Selesai (Nonaktif)
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Belum diset</span>
                                    @endif
                                </td>

                                {{-- Aksi --}}
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        {{-- Tombol Edit / Aktifkan Periode --}}
                                        @php
                                            $btnText = ($magang && (today()->gt($magang->tanggal_selesai) || $magang->status === \App\Enums\StatusMagang::Completed)) ? 'Aktifkan' : 'Periode';
                                        @endphp
                                        <button type="button"
                                                @click="openPeriodeModal({
                                                    id: {{ $mhs->id }},
                                                    name: '{{ addslashes($mhs->name) }}',
                                                    mulai: '{{ $magang?->tanggal_mulai?->format('Y-m-d') ?? '' }}',
                                                    selesai: '{{ $magang?->tanggal_selesai?->format('Y-m-d') ?? '' }}',
                                                    status: '{{ $magang?->status?->value ?? 'active' }}',
                                                    no_surat: '{{ addslashes($magang?->no_surat ?? '') }}'
                                                })"
                                                class="no-async inline-flex items-center px-3 py-1.5 theme-soft border theme-border-soft rounded-xl text-xs font-semibold transition"
                                                title="Edit Periode / Aktifkan Kembali">
                                            <span>{{ $btnText }}</span>
                                        </button>

                                        {{-- Tombol Laporan --}}
                                        <a href="{{ route('admin.mahasiswa.laporan', $mhs->id) }}" 
                                           class="no-async inline-flex items-center px-3 py-1.5 theme-btn-primary rounded-xl text-xs font-semibold transition">
                                            <span>Laporan</span>
                                        </a>

                                        {{-- Tombol Logbook --}}
                                        <a href="{{ route('admin.logbook.index', ['search' => $mhs->name]) }}" 
                                           class="inline-flex items-center px-3 py-1.5 bg-white border border-slate-200 text-slate-700 theme-hover-soft rounded-xl text-xs font-semibold transition">
                                            <span>Logbook &rarr;</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-gray-400">
                                    <p class="text-sm font-medium text-gray-500">Belum ada mahasiswa magang aktif</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Informasi & Pagination --}}
            <div class="mt-auto px-5 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-2 bg-gray-50/40">
                <div class="text-xs text-gray-500">
                    @if($mahasiswas->total() > 0)
                        Menampilkan {{ $mahasiswas->firstItem() }} - {{ $mahasiswas->lastItem() }} dari {{ $mahasiswas->total() }} mahasiswa
                    @else
                        Tidak ada data mahasiswa
                    @endif
                </div>
                @if($mahasiswas->hasPages())
                    <div>
                        {{ $mahasiswas->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- MODAL PERIODE MAGANG --}}
        <div x-show="modalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="modalOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm"
             style="display:none;">

            <div @click.stop
                 x-show="modalOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md overflow-hidden">

                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-[#F8FAFC]">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl theme-bg text-white flex items-center justify-center text-xs font-bold">
                            PR
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-[#0F172A]">Atur Periode Magang</h3>
                            <p class="text-xs text-slate-500" x-text="form.name"></p>
                        </div>
                    </div>
                    <button type="button" @click="modalOpen = false" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition">&times;</button>
                </div>

                <form @submit.prevent="submitPeriode($event)">
                    @csrf
                    <div class="p-6 space-y-4">
                        <div class="p-3 rounded-xl theme-soft border theme-border-soft text-xs leading-relaxed">
                            Mahasiswa hanya dapat presensi pada rentang tanggal masuk &amp; keluar ini. Jika ingin magang kembali, perbarui tanggal masuk &amp; keluar lalu simpan.
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[#0F172A] mb-1">Tanggal Masuk (Mulai) *</label>
                                <input type="date" name="tanggal_mulai" x-model="form.tanggal_mulai" required
                                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl text-[#0F172A]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#0F172A] mb-1">Tanggal Keluar (Selesai) *</label>
                                <input type="date" name="tanggal_selesai" x-model="form.tanggal_selesai" required
                                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl text-[#0F172A]">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#0F172A] mb-1">Status Keaktifan Magang *</label>
                            <select name="status" x-model="form.status" required
                                    class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl text-[#0F172A] bg-white">
                                <option value="active">Aktif (Bisa Presensi &amp; Akses Fitur Mahasiswa)</option>
                                <option value="completed">Selesai (Nonaktif)</option>
                                <option value="terminated">Dihentikan / Nonaktif</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#0F172A] mb-1">Nomor Surat Tugas / Penerimaan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <input type="text" name="no_surat" x-model="form.no_surat" placeholder="Contoh: B-120/02340/KP.010/2026"
                                   class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl text-[#0F172A]">
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-[#F8FAFC] border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200/70 transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="loading"
                                class="px-5 py-2 rounded-xl theme-btn-primary text-xs font-semibold transition disabled:opacity-60 flex items-center gap-1.5">
                            <span x-show="!loading">Simpan &amp; Terapkan</span>
                            <span x-show="loading" style="display:none;">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- BAGIAN BAWAH: MANAJEMEN ALOKASI TIM        -->
    <!-- ========================================== -->
    <div x-data="alokasiApp()" class="pt-6 border-t border-slate-200 space-y-6">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Penempatan Peserta</p>
                <h2 class="text-xl font-bold text-[#0F172A] tracking-tight">Alokasi Tim &amp; Rumpun Jurusan</h2>
                <p class="text-sm text-slate-500 mt-1">Tentukan penempatan divisi untuk mahasiswa magang.</p>
            </div>
            <div class="flex gap-3">
                <div class="bg-white px-5 py-3 rounded-xl border border-slate-200 text-center">
                    <span class="block text-xs text-slate-500 font-semibold uppercase tracking-wider mb-1">Total Aktif</span>
                    <span class="font-bold text-2xl text-[#0F172A]">{{ $totalPesertaAktif }}</span>
                </div>
                <div class="bg-white px-5 py-3 rounded-xl border border-slate-200 text-center">
                    <span class="block text-xs theme-text font-semibold uppercase tracking-wider mb-1">Belum Ada Tim</span>
                    <span class="font-bold text-2xl theme-text">{{ $unassignedCount }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 font-semibold text-slate-600 text-xs uppercase tracking-wider bg-[#F8FAFC]">
                            <th class="py-3.5 px-6">Nama Mahasiswa</th>
                            <th class="py-3.5 px-6">Rumpun Jurusan</th>
                            <th class="py-3.5 px-6">Tim Penempatan</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($mahasiswas as $mhs)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-6 font-semibold text-[#0F172A]">{{ $mhs->name }}</td>
                            <td class="py-4 px-6 text-slate-600">
                                {{ $mhs->mahasiswaProfile->rumpunJurusan->nama ?? 'Belum diset' }}
                            </td>
                            <td class="py-4 px-6">
                                @if($mhs->magang && $mhs->magang->tim)
                                    <span class="inline-flex px-3 py-1 theme-soft font-semibold rounded-full text-xs">{{ $mhs->magang->tim->nama }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Belum dialokasikan</span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-right">
                                <button type="button" @click="openModal({{ $mhs->id }})" class="px-4 py-2 theme-btn-primary text-xs font-semibold rounded-xl transition">
                                    Edit / Alokasi
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL POPUP ALOKASI -->
        <div x-show="isModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" @click="closeModal()"></div>

            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-slate-200">
                    
                    <div class="bg-[#F8FAFC] px-6 py-4 border-b border-slate-200 flex justify-between items-center">
                        <div>
                            <h3 class="text-base font-bold text-[#0F172A]">Form Alokasi Penempatan</h3>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="'Mahasiswa: ' + (userData.name ?? '')"></p>
                        </div>
                        <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                    </div>

                    <div class="px-6 py-6">
                        <div x-show="isLoading" class="text-center py-8">
                            <span class="text-sm font-medium text-slate-500">Memuat data...</span>
                        </div>

                        <form x-show="!isLoading" @submit.prevent="saveChanges" class="space-y-5">
                            <div>
                                <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Tim Penempatan Utama</label>
                                <select x-model="formData.tim_id" class="w-full border border-slate-200 rounded-xl text-sm px-3.5 py-2.5 text-[#0F172A] bg-white">
                                    <option value="">-- Belum Dialokasikan --</option>
                                    @foreach($daftarTim as $tim)
                                        <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
                                <button type="button" @click="closeModal()" class="px-4 py-2 bg-slate-100 text-slate-700 font-semibold rounded-xl text-xs hover:bg-slate-200 transition">Batal</button>
                                <button type="submit" class="px-5 py-2 theme-btn-primary font-semibold rounded-xl text-xs transition">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- SCRIPT JS LANGSUNG DI SINI --}}
<script>
    function alokasiApp() {
        return {
            isModalOpen: false,
            isLoading: false,
            userData: {},
            formData: { tim_id: '', jurusan_id: '' },

            openModal(userId) {
                this.isModalOpen = true;
                this.isLoading = true;
                this.userData = {};
                
                fetch(`/admin/mahasiswa/${userId}/detail`)
                    .then(res => res.json())
                    .then(data => {
                        this.userData = data;
                        this.formData.tim_id = data.magang ? (data.magang.tim_id || '') : '';
                        this.formData.jurusan_id = data.profile ? (data.profile.jurusan_id || '') : '';
                        this.isLoading = false;
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Gagal memuat data.');
                        this.isLoading = false;
                    });
            },

            closeModal() {
                this.isModalOpen = false;
            },

            saveChanges() {
                const userId = this.userData.id;
                
                fetch(`/admin/mahasiswa/${userId}/alokasi`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.formData)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        this.closeModal();
                        window.location.reload();
                    } else {
                        alert('Gagal menyimpan.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Terjadi kesalahan sistem.');
                });
            }
        }
    }
</script>
@endsection