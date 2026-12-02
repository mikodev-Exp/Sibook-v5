@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Manajemen User & Alokasi Tim')

@section('content')
<div x-data="userManagement()" class="max-w-6xl mx-auto space-y-6">
    
    <!-- Header & Statistik -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Mahasiswa</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola data peserta magang dan alokasi tim penempatan.</p>
        </div>
        <div class="flex gap-3">
            <div class="bg-white px-4 py-2 rounded-xl border border-slate-200 shadow-sm text-center">
                <span class="block text-xs text-slate-500">Total Aktif</span>
                <span class="font-bold text-slate-800" id="total-aktif-text">{{ $totalPesertaAktif }}</span>
            </div>
            <div class="bg-white px-4 py-2 rounded-xl border border-slate-200 shadow-sm text-center">
                <span class="block text-xs text-slate-500">Belum Ada Tim</span>
                <span class="font-bold text-orange-600" id="unassigned-text">{{ $unassignedCount }}</span>
            </div>
        </div>
    </div>

    <!-- Filter Pencarian -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row gap-4">
        <form method="GET" action="{{ route('superuser.users.index') }}" class="flex flex-col sm:flex-row gap-4 w-full">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, universitas..." 
                   class="flex-1 border-slate-300 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-sm">
            
            <select name="tim_id" class="border-slate-300 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-sm">
                <option value="">Semua Tim</option>
                <option value="unassigned" {{ request('tim_id') == 'unassigned' ? 'selected' : '' }}>Belum Dialokasikan</option>
                @foreach($daftarTim as $tim)
                    <option value="{{ $tim->id }}" {{ request('tim_id') == $tim->id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                @endforeach
            </select>

            <select name="status" class="border-slate-300 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-sm">
                <option value="">Semua Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Selesai</option>
            </select>

            <button type="submit" class="px-6 py-2 bg-slate-800 text-white font-semibold rounded-xl hover:bg-slate-900 transition text-sm">
                Filter
            </button>
        </form>
    </div>

    <!-- Tabel Mahasiswa -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <th class="py-4 px-5">Nama & Akademik</th>
                        <th class="py-4 px-5">Periode Magang</th>
                        <th class="py-4 px-5">Tim Penempatan</th>
                        <th class="py-4 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-4 px-5">
                            <div class="font-bold text-slate-900">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->mahasiswaProfile->universitas ?? '-' }}</div>
                            <div class="text-xs text-slate-400">{{ $user->email }}</div>
                        </td>
                        <td class="py-4 px-5">
                            @if($user->magang)
                                <div class="font-medium text-slate-800">
                                    {{ \Carbon\Carbon::parse($user->magang->tanggal_mulai)->format('d M Y') }} - 
                                    {{ \Carbon\Carbon::parse($user->magang->tanggal_selesai)->format('d M Y') }}
                                </div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $user->magang->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $user->magang->status }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400 italic">Belum ada data magang</span>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            @if($user->magang && $user->magang->tim)
                                <span class="px-3 py-1 bg-orange-100 text-orange-700 font-bold rounded-lg text-xs">
                                    {{ $user->magang->tim->nama }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400 italic">Belum dialokasikan</span>
                            @endif
                        </td>
                        <td class="py-4 px-5 text-center">
                            <button @click="openModal({{ $user->id }})" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                                Edit / Alokasi
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-12 text-center text-slate-500">Tidak ada data mahasiswa ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 bg-slate-50">
            {{ $users->links() }}
        </div>
    </div>

    <!-- MODAL POPUP ALOKASI TIM -->
    <div x-show="isModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" @click="closeModal()"></div>

        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-slate-200">
                
                <!-- Header Modal -->
                <div class="bg-slate-50 px-6 py-5 border-b border-slate-200 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900" id="modal-title">Data Peserta & Alokasi Penempatan</h3>
                        <p class="text-sm text-slate-500" x-text="'Nama: ' + userData.name"></p>
                    </div>
                    <button @click="closeModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>

                <!-- Body Modal -->
                <div class="px-6 py-4 space-y-6 max-h-[70vh] overflow-y-auto">
                    <!-- Loader -->
                    <div x-show="isLoading" class="text-center py-10">
                        <span class="text-sm font-semibold text-slate-500">Memuat data...</span>
                    </div>

                    <!-- Konten Data -->
                    <div x-show="!isLoading" class="space-y-6">
                        
                        <!-- Info Singkat -->
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="block text-xs text-slate-500 mb-1">Universitas</span>
                                <span class="font-bold text-slate-800" x-text="userData.profile?.universitas || '-'"></span>
                            </div>
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="block text-xs text-slate-500 mb-1">Program Studi</span>
                                <span class="font-bold text-slate-800" x-text="userData.profile?.program_studi || '-'"></span>
                            </div>
                        </div>

                        <!-- Periode Magang -->
                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 flex justify-between items-center">
                            <div>
                                <span class="block text-xs text-slate-500 mb-1">Periode & Status Magang</span>
                                <span class="font-bold text-slate-800" x-text="userData.magang?.periode || 'Belum ada data'"></span>
                            </div>
                            <span class="px-3 py-1 bg-green-100 text-green-700 font-bold text-xs rounded-lg" x-text="userData.magang?.status_label || 'Belum Ada'"></span>
                        </div>

                        <!-- Form Alokasi -->
                        <form @submit.prevent="saveChanges" class="space-y-5 p-5 bg-orange-50 border border-orange-100 rounded-2xl">
                            <h4 class="font-bold text-orange-800 border-b border-orange-200 pb-2">Form Alokasi</h4>
                            
                            <!-- Pilihan Tim -->
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-1">Tim Penempatan Utama</label>
                                <select x-model="formData.tim_id" class="w-full border-slate-300 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-sm">
                                    <option value="">-- Belum Dialokasikan --</option>
                                    <!-- Looping Tim dari Controller -->
                                    @foreach($daftarTim as $tim)
                                        <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Pilihan Rumpun Jurusan -->
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-1">Rumpun Jurusan</label>
                                <select x-model="formData.jurusan_id" class="w-full border-slate-300 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-sm">
                                    <option value="">-- Pilih Rumpun --</option>
                                    @foreach($daftarJurusan as $jurusan)
                                        <option value="{{ $jurusan->id }}">{{ $jurusan->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- Tombol Simpan -->
                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="px-6 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-sm transition-colors shadow-md">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function userManagement() {
        return {
            isModalOpen: false,
            isLoading: false,
            userData: {},
            formData: {
                tim_id: '',
                jurusan_id: ''
            },

            openModal(userId) {
                this.isModalOpen = true;
                this.isLoading = true;
                this.userData = {};
                this.formData.tim_id = '';
                this.formData.jurusan_id = '';

                // Fetch data dari Controller (Method show)
                fetch(`/superuser/users/${userId}`)
                    .then(response => response.json())
                    .then(data => {
                        this.userData = data;
                        
                        // Set nilai form sesuai data saat ini
                        if (data.magang) {
                            this.formData.tim_id = data.magang.tim_id || '';
                        }
                        if (data.profile) {
                            this.formData.jurusan_id = data.profile.jurusan_id || '';
                        }
                        
                        this.isLoading = false;
                    })
                    .catch(error => {
                        console.error('Error fetching user data:', error);
                        this.isLoading = false;
                        alert('Gagal memuat data user.');
                    });
            },

            closeModal() {
                this.isModalOpen = false;
            },

            saveChanges() {
                const userId = this.userData.id;
                
                // Fetch update ke Controller (Method update)
                fetch(`/superuser/users/${userId}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.formData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        this.closeModal();
                        window.location.reload(); // Reload halaman agar tabel terupdate
                    } else {
                        alert('Gagal menyimpan data.');
                    }
                })
                .catch(error => {
                    console.error('Error saving changes:', error);
                    alert('Terjadi kesalahan saat menyimpan data.');
                });
            }
        }
    }
</script>
@endsection