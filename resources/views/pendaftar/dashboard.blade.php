@extends('layouts.role', ['role' => 'pendaftar'])

@section('title', 'Status Pendaftaran')

@section('content')
@php
    $user = auth()->user();
    $permohonan = $user->permohonanMagang;
@endphp

<div class="max-w-4xl mx-auto space-y-6">

    {{-- Header Identitas Pendaftar --}}
    <div class="bg-white rounded-2xl p-5 sm:p-7 border border-slate-200">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Portal Pendaftar</p>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                    {{ $user->name }}
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Nomor Pendaftar #{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }} • {{ $user->email }}
                </p>
            </div>

            <div>
                @if($permohonan)
                    @if($permohonan->status === \App\Enums\StatusPermohonan::Submitted)
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold theme-soft">
                            Status: Menunggu Pemeriksaan Admin
                        </span>
                    @elseif($permohonan->status === \App\Enums\StatusPermohonan::ReviewedByAdmin)
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold theme-soft">
                            Status: Menunggu Persetujuan Akhir
                        </span>
                    @elseif($permohonan->status === \App\Enums\StatusPermohonan::Approved)
                        {{-- BADGE HIJAU JIKA DISETUJUI --}}
                        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold bg-[#ECFDF5] text-[#059669] border border-[#059669]/20 shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                            Status: Diterima (Magang Aktif)
                        </span>
                    @elseif($permohonan->status === \App\Enums\StatusPermohonan::Rejected)
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">
                            Status: Ditolak
                        </span>
                    @endif
                @else
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                        Belum Mengajukan
                    </span>
                @endif
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div>
                <span class="text-slate-500 block text-xs">Program</span>
                <span class="font-semibold text-[#0F172A]">Magang BPS Surabaya</span>
            </div>
            <div>
                <span class="text-slate-500 block text-xs">Status Akun</span>
                <span class="font-semibold text-[#059669]">Terdaftar</span>
            </div>
            <div>
                <span class="text-slate-500 block text-xs">Pembaruan Terakhir</span>
                <span class="font-semibold text-[#0F172A]">{{ $permohonan ? $permohonan->updated_at->format('d M Y, H:i') : now()->format('d M Y') }} WIB</span>
            </div>
        </div>
    </div>

    {{-- Konten Utama --}}
    @if(!$permohonan)
        <div class="bg-white rounded-2xl p-8 sm:p-12 text-center border border-slate-200">
            <h3 class="text-lg font-semibold text-[#0F172A]">Permohonan Belum Dibuat</h3>
            <p class="text-sm text-slate-500 max-w-md mx-auto mt-1.5 mb-6">
                Anda sudah memiliki akun pendaftar, silakan lengkapi formulir dan unggah berkas persyaratan magang.
            </p>
            <a href="{{ route('pendaftar.register') }}"
               class="inline-flex items-center justify-center px-6 py-3 theme-btn-primary rounded-xl font-semibold text-sm">
                Isi &amp; Ajukan Permohonan
            </a>
        </div>
    @else
        {{-- BANNER KHUSUS JIKA SUDAH DISETUJUI --}}
        @if($permohonan->status === \App\Enums\StatusPermohonan::Approved)
            <div class="bg-[#059669] text-white rounded-2xl p-6 shadow-md flex items-center gap-4">
                <div class="w-12 h-12 bg-white text-[#059669] rounded-full flex items-center justify-center text-2xl shadow-sm flex-shrink-0">
                    🎉
                </div>
                <div>
                    <h3 class="text-xl font-bold">Selamat, Anda Diterima!</h3>
                    <p class="text-sm mt-1 text-emerald-100">Anda telah resmi menjadi Mahasiswa Magang di BPS Kota Surabaya. Silakan cek menu di sidebar untuk mulai menggunakan fitur mahasiswa.</p>
                </div>
            </div>
        @endif

        @php
            $pSt = $permohonan->status;
            $isApproved = ($pSt === \App\Enums\StatusPermohonan::Approved);
            
            $pStep = match($pSt) {
                \App\Enums\StatusPermohonan::Draft           => 1,
                \App\Enums\StatusPermohonan::Submitted       => 2,
                \App\Enums\StatusPermohonan::ReviewedByAdmin => 3,
                \App\Enums\StatusPermohonan::Approved        => 4,
                \App\Enums\StatusPermohonan::Rejected        => ($permohonan->approved_by ? 3 : 2),
                default                                      => 1,
            };

            $pipelineStages = [
                1 => ['title' => 'Diajukan', 'desc' => 'Berkas pendaftaran diterima'],
                2 => ['title' => 'Diperiksa Admin', 'desc' => 'Pemeriksaan kelengkapan berkas'],
                3 => ['title' => 'Ujian Dan Wasancara', 'desc' => 'Verifikasi dan Penilaian'],
                4 => [
                    'title' => $pSt === \App\Enums\StatusPermohonan::Approved ? 'Disetujui' : ($pSt === \App\Enums\StatusPermohonan::Rejected ? 'Ditolak' : 'Menunggu Keputusan Akhir'),
                    'desc'  => $pSt === \App\Enums\StatusPermohonan::Approved ? 'Resmi menjadi peserta magang' : ($pSt === \App\Enums\StatusPermohonan::Rejected ? 'Permohonan belum dapat diterima' : 'Menunggu keputusan akhir')
                ],
            ];
        @endphp

        {{-- Alur Verifikasi --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200">
            <div class="pb-4 mb-5 border-b border-slate-100">
                <h3 class="text-base font-semibold text-[#0F172A]">Tahapan Verifikasi Permohonan</h3>
                <p class="text-sm text-slate-500 mt-0.5">Progres seleksi dan persetujuan berkas Anda.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @foreach($pipelineStages as $sNum => $sData)
                    @php
                        $isPast = false;
                        $isCur  = false;
                        $isFail = false;

                        if ($isApproved) {
                            // JIKA SUDAH APPROVED, SEMUA TAHAPAN JADI HIJAU (SELESAI)
                            $isPast = true;
                        } elseif ($pSt === \App\Enums\StatusPermohonan::Rejected) {
                            if ($sNum < $pStep) $isPast = true;
                            elseif ($sNum === $pStep) $isFail = true;
                        } else {
                            if ($sNum < $pStep) $isPast = true;
                            elseif ($sNum === $pStep) $isCur = true;
                        }
                    @endphp

                    <div class="p-4 rounded-xl border transition
                        {{ $isFail ? 'bg-slate-100 border-slate-300 text-[#0F172A]' : ($isCur ? 'theme-soft theme-border-soft text-[#0F172A]' : ($isPast ? 'bg-[#ECFDF5]/60 border-[#059669]/20 text-[#0F172A]' : 'bg-white border-slate-200 text-slate-400')) }}">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center
                                {{ $isFail ? 'bg-[#0F172A] text-white' : ($isCur ? 'theme-bg text-white' : ($isPast ? 'bg-[#059669] text-white' : 'bg-slate-100 text-slate-500')) }}">
                                {{ $isPast ? '✓' : $sNum }}
                            </span>
                            @if($isCur)
                                <span class="text-xs font-semibold theme-text">Proses</span>
                            @elseif($isPast)
                                <span class="text-xs font-semibold text-[#059669]">Selesai</span>
                            @elseif($isFail)
                                <span class="text-xs font-semibold text-[#0F172A]">Ditolak</span>
                            @endif
                        </div>
                        <h4 class="text-sm font-semibold text-[#0F172A]">{{ $sData['title'] }}</h4>
                        <p class="text-xs mt-1 leading-relaxed {{ $isCur || $isPast || $isFail ? 'text-slate-600' : 'text-slate-400' }}">
                            {{ $sData['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Data Diri & Rencana Periode --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6">
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200">
                <h3 class="text-base font-semibold text-[#0F172A] pb-3.5 mb-4 border-b border-slate-100">Data Diri Calon Peserta</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Nama Lengkap</dt>
                        <dd class="font-semibold text-[#0F172A] text-right">{{ $user->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Tanggal Lahir</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $user->mahasiswaProfile?->tanggal_lahir ? $user->mahasiswaProfile->tanggal_lahir->translatedFormat('d F Y') : '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Email</dt>
                        <dd class="font-medium text-[#0F172A] text-right break-all">{{ $user->email }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Nomor HP</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $user->mahasiswaProfile->no_hp ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Perguruan Tinggi</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $user->mahasiswaProfile->universitas ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Program Studi</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $user->mahasiswaProfile->program_studi ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Instagram</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $user->mahasiswaProfile->username_ig ? '@' . ltrim($user->mahasiswaProfile->username_ig, '@') : '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200">
                <h3 class="text-base font-semibold text-[#0F172A] pb-3.5 mb-4 border-b border-slate-100">Rencana Periode &amp; Ketentuan</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Tanggal Mulai</dt>
                        <dd class="font-semibold text-[#0F172A] text-right">{{ \Carbon\Carbon::parse($permohonan->tanggal_mulai_rencana)->format('d M Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Tanggal Selesai</dt>
                        <dd class="font-semibold text-[#0F172A] text-right">{{ \Carbon\Carbon::parse($permohonan->tanggal_selesai_rencana)->format('d M Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Konversi SKS</dt>
                        <dd class="text-right font-semibold {{ $user->mahasiswaProfile->status_konversi ? 'theme-text' : 'text-slate-600' }}">
                            {{ $user->mahasiswaProfile->status_konversi ? 'Ya (Konversi SKS)' : 'Tidak (Jalur Mandiri)' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Perangkat Pribadi</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $user->mahasiswaProfile->device ?? 'Laptop Pribadi' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-50">
                        <dt class="text-slate-500">Asuransi Kesehatan</dt>
                        <dd class="font-medium text-[#0F172A] text-right">
                            {{ $user->mahasiswaProfile->asuransi_kegiatan ?? ($user->mahasiswaProfile->punya_bpjs ? 'BPJS Ketenagakerjaan' : 'Tidak Ada') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2 py-1">
                        <dt class="text-slate-500">Tanggal Submit</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $permohonan->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Status Ujian Kompetensi --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-5 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-[#0F172A]">Status Ujian Kompetensi</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Pantau hasil seleksi kompetensi secara berkala.</p>
                </div>
                <a href="{{ route('pendaftar.ujian.index') }}" class="text-sm font-semibold theme-text hover:opacity-80">
                    Buka Halaman Ujian &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach([
                    ['label' => 'Tahap 1', 'title' => 'Tes Kemampuan Dasar', 'val' => $permohonan->status_ujian_tulis, 'nilai' => $permohonan->nilai_tulis ?? $permohonan->nilai_esai],
                    ['label' => 'Tahap 2', 'title' => 'Wawancara', 'val' => $permohonan->status_interview, 'nilai' => $permohonan->nilai_interview],
                ] as $ujian)
                    <div class="p-4 rounded-xl border border-slate-200 bg-[#F8FAFC] flex items-center justify-between">
                        <div>
                            <span class="text-xs text-slate-500 block">{{ $ujian['label'] }}</span>
                            <span class="text-sm font-semibold text-[#0F172A]">{{ $ujian['title'] }}</span>
                            @if($ujian['nilai'] !== null)
                                <span class="block text-xs font-bold text-slate-600 mt-1">Nilai: {{ $ujian['nilai'] }}</span>
                            @endif
                        </div>
                        @if($ujian['val'] === 'lulus')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus</span>
                        @elseif($ujian['val'] === 'gagal')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Gagal</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-white border border-slate-200 text-slate-600">Menunggu</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Informasi Peninjauan --}}
        @if($permohonan->status === \App\Enums\StatusPermohonan::Submitted || $permohonan->status === \App\Enums\StatusPermohonan::ReviewedByAdmin)
            <div class="p-5 rounded-2xl theme-soft border theme-border-soft">
                <h4 class="text-sm font-semibold theme-text">Sedang Dalam Pemeriksaan</h4>
                <p class="text-sm text-slate-700 mt-1 leading-relaxed">
                    Pengajuan Anda sedang dalam antrean pemeriksaan dokumen oleh tim BPS Kota Surabaya. Pembaruan status akan tampil otomatis di halaman ini.
                </p>
            </div>
        @elseif($permohonan->status === \App\Enums\StatusPermohonan::Rejected)
            <div class="p-5 rounded-2xl bg-white border border-slate-300 border-l-4 border-l-[#0F172A]">
                <h4 class="text-sm font-semibold text-[#0F172A]">Permohonan Tidak Diterima</h4>
                <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                    Catatan Admin: {{ $permohonan->catatan_admin ?? $permohonan->catatan_superuser ?? 'Kapasitas kuota untuk jurusan terkait telah penuh atau berkas belum memenuhi kualifikasi.' }}
                </p>
            </div>
        @endif
    @endif

</div>
@endsection