@extends('layouts.role', ['role' => 'pendaftar'])

@section('title', 'Applicant Pass & Status Pendaftaran')

@section('content')
@php
    $user = auth()->user();
    $permohonan = $user->permohonanMagang;
@endphp

<div class="max-w-4xl mx-auto space-y-6">

    {{-- Applicant Pass Header Card --}}
    <div class="bg-zinc-950 text-white rounded-3xl p-8 border border-zinc-800 shadow-xl relative overflow-hidden">
        <div class="absolute -right-16 -bottom-16 w-64 h-64 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 pb-6 border-b border-zinc-800/80">
            <div>
                <span class="text-[10px] font-mono-tag uppercase tracking-widest text-zinc-400 block mb-1.5">// APPLICANT PASS IDENTIFIER</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                    {{ $user->name }}
                </h1>
                <p class="text-xs text-zinc-400 mt-1 font-mono-tag">PASS ID: #SB-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }} • {{ $user->email }}</p>
            </div>

            <div>
                @if($permohonan)
                    @if($permohonan->status === \App\Enums\StatusPermohonan::Submitted)
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-mono-tag font-bold bg-amber-950/80 text-amber-300 border border-amber-500/30">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                            STATUS: REVIEW ADMIN
                        </span>
                    @elseif($permohonan->status === \App\Enums\StatusPermohonan::ReviewedByAdmin)
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-mono-tag font-bold bg-blue-950/80 text-blue-300 border border-blue-500/30">
                            <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
                            STATUS: FINALISASI SUPER USER
                        </span>
                    @elseif($permohonan->status === \App\Enums\StatusPermohonan::Approved)
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-mono-tag font-bold bg-emerald-950/80 text-emerald-300 border border-emerald-500/30">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            STATUS: DISETUJUI (MAGANG AKTIF)
                        </span>
                    @elseif($permohonan->status === \App\Enums\StatusPermohonan::Rejected)
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-mono-tag font-bold bg-rose-950/80 text-rose-300 border border-rose-500/30">
                            <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                            STATUS: DITOLAK
                        </span>
                    @endif
                @else
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-mono-tag font-bold bg-zinc-800 text-zinc-300 border border-zinc-700">
                        STATUS: BELUM MENGAJUKAN
                    </span>
                @endif
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between text-xs font-mono-tag text-zinc-400 gap-4">
            <div>
                <span class="text-zinc-500 block text-[10px]">PROGRAM</span>
                <span class="text-zinc-200">BPS SURABAYA INTERNSHIP</span>
            </div>
            <div>
                <span class="text-zinc-500 block text-[10px]">VERIFIKASI</span>
                <span class="text-emerald-400 font-semibold">ON-CHAIN DATABASE</span>
            </div>
            <div>
                <span class="text-zinc-500 block text-[10px]">TERAKHIR DIPERBARUI</span>
                <span class="text-zinc-200">{{ $permohonan ? $permohonan->updated_at->format('d M Y, H:i') : now()->format('d M Y') }} WIB</span>
            </div>
        </div>
    </div>

    {{-- Main Content Section --}}
    @if(!$permohonan)
        <div class="bg-white rounded-3xl p-12 text-center border border-zinc-200/80 shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-zinc-100 border border-zinc-200 text-zinc-700 mx-auto flex items-center justify-center font-bold text-xl mb-4 font-mono-tag">
                +
            </div>
            <h3 class="text-lg font-bold text-zinc-950 mb-1">Permohonan Belum Dibuat</h3>
            <p class="text-xs text-zinc-500 max-w-sm mx-auto mb-6">
                Anda telah memiliki akun pendaftar, namun belum mengisi formulir dan mengunggah berkas persyaratan magang.
            </p>
            <a href="{{ route('pendaftar.register') }}" 
               class="inline-flex items-center gap-2 px-6 py-3 bg-zinc-950 text-white rounded-xl hover:bg-zinc-800 transition font-semibold text-xs font-mono-tag shadow-md">
                <span>Isi & Ajukan Permohonan Sekarang</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    @else
        {{-- Pipeline Verifikasi Berjenjang --}}
        @php
            $pSt = $permohonan->status;
            // Tahap 1: Diajukan, Tahap 2: Ditinjau Admin, Tahap 3: Ditinjau Super Admin, Tahap 4: Keputusan Akhir
            $pStep = match($pSt) {
                \App\Enums\StatusPermohonan::Draft           => 1,
                \App\Enums\StatusPermohonan::Submitted       => 2, // Berkas diajukan, sedang ditinjau Admin
                \App\Enums\StatusPermohonan::ReviewedByAdmin => 3, // Lolos admin, sedang ditinjau Super Admin
                \App\Enums\StatusPermohonan::Approved        => 4, // Disetujui
                \App\Enums\StatusPermohonan::Rejected        => ($permohonan->approved_by ? 3 : 2), // Ditolak di admin atau super admin
                default                                      => 1,
            };

            $pipelineStages = [
                1 => ['title' => 'Diajukan', 'desc' => 'Berkas pendaftaran masuk'],
                2 => ['title' => 'Ditinjau Admin', 'desc' => 'Verifikasi kelayakan berkas'],
                3 => ['title' => 'Ditinjau Super Admin', 'desc' => 'Evaluasi kelayakan akhir'],
                4 => [
                    'title' => $pSt === \App\Enums\StatusPermohonan::Approved ? 'Disetujui' : ($pSt === \App\Enums\StatusPermohonan::Rejected ? 'Ditolak' : 'Keputusan Akhir'),
                    'desc'  => $pSt === \App\Enums\StatusPermohonan::Approved ? 'Resmi menjadi mahasiswa magang' : ($pSt === \App\Enums\StatusPermohonan::Rejected ? 'Permohonan tidak lolos' : 'Disetujui / Ditolak')
                ],
            ];
        @endphp

        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-zinc-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-4 mb-6 border-b border-zinc-100">
                <div>
                    <span class="text-[10px] font-mono-tag uppercase tracking-widest text-zinc-400 block mb-0.5">// VERIFICATION PIPELINE</span>
                    <h3 class="text-sm font-bold text-zinc-950 uppercase tracking-wide">Alur Tahapan Kurasi &amp; Persetujuan</h3>
                </div>
                <span class="text-[11px] font-mono-tag px-2.5 py-1 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200">
                    HIERARKI 2 TINGKAT
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 relative">
                @foreach($pipelineStages as $sNum => $sData)
                    @php
                        $isPast = false;
                        $isCur  = false;
                        $isFail = false;

                        if ($pSt === \App\Enums\StatusPermohonan::Rejected) {
                            if ($sNum < $pStep) {
                                $isPast = true;
                            } elseif ($sNum === $pStep) {
                                $isFail = true;
                            }
                        } else {
                            if ($sNum < $pStep) {
                                $isPast = true;
                            } elseif ($sNum === $pStep) {
                                $isCur = true;
                            }
                        }
                    @endphp

                    <div class="p-4 rounded-2xl border transition-all flex flex-col justify-between
                        {{ $isFail ? 'bg-rose-50/60 border-rose-200 text-rose-900' : ($isCur ? 'bg-blue-50/60 border-blue-200 text-blue-900 shadow-xs' : ($isPast ? 'bg-zinc-50 border-zinc-200/60 text-zinc-800' : 'bg-white border-zinc-100 text-zinc-400')) }}">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-6 h-6 rounded-lg text-xs font-mono-tag font-bold flex items-center justify-center
                                    {{ $isFail ? 'bg-rose-600 text-white' : ($isCur ? 'bg-blue-600 text-white' : ($isPast ? 'bg-emerald-600 text-white' : 'bg-zinc-100 text-zinc-400')) }}">
                                    @if($isPast)
                                        ✓
                                    @elseif($isFail)
                                        ✕
                                    @else
                                        {{ $sNum }}
                                    @endif
                                </span>
                                @if($isCur)
                                    <span class="text-[9px] font-mono-tag uppercase font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-200">
                                        Proses
                                    </span>
                                @elseif($isPast)
                                    <span class="text-[9px] font-mono-tag uppercase font-bold text-emerald-600">
                                        Selesai
                                    </span>
                                @elseif($isFail)
                                    <span class="text-[9px] font-mono-tag uppercase font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800">
                                        Gagal
                                    </span>
                                @endif
                            </div>
                            <h4 class="text-xs font-bold leading-snug">{{ $sData['title'] }}</h4>
                            <p class="text-[11px] mt-1 leading-relaxed {{ $isCur || $isPast ? 'text-zinc-600' : 'text-zinc-400' }}">
                                {{ $sData['desc'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Data Diri & Detail Magang Grid --}}
        <div class="grid md:grid-cols-2 gap-6">
            
            {{-- Data Diri --}}
            <div class="bg-white rounded-3xl p-7 border border-zinc-200/80 shadow-sm">
                <div class="flex items-center gap-3 pb-4 mb-4 border-b border-zinc-100">
                    <span class="w-7 h-7 rounded-lg bg-zinc-950 text-white flex items-center justify-center font-mono-tag text-xs font-bold">A</span>
                    <h3 class="text-sm font-bold text-zinc-950 uppercase tracking-wide">Data Diri Calon Peserta</h3>
                </div>
                <dl class="space-y-3 text-xs">
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">NAMA LENGKAP</dt>
                        <dd class="font-bold text-zinc-900 text-right">{{ $user->name }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">EMAIL</dt>
                        <dd class="font-medium text-zinc-900 text-right">{{ $user->email }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">NOMOR HP</dt>
                        <dd class="font-mono-tag text-zinc-900 text-right">{{ $user->mahasiswaProfile->no_hp ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">PERGURUAN TINGGI</dt>
                        <dd class="font-medium text-zinc-900 text-right">{{ $user->mahasiswaProfile->universitas ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">PROGRAM STUDI</dt>
                        <dd class="font-medium text-zinc-900 text-right">{{ $user->mahasiswaProfile->program_studi ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">INSTAGRAM</dt>
                        <dd class="font-mono-tag text-zinc-900 text-right">{{ $user->mahasiswaProfile->username_ig ? '@'.$user->mahasiswaProfile->username_ig : '-' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Detail Magang --}}
            <div class="bg-white rounded-3xl p-7 border border-zinc-200/80 shadow-sm">
                <div class="flex items-center gap-3 pb-4 mb-4 border-b border-zinc-100">
                    <span class="w-7 h-7 rounded-lg bg-zinc-950 text-white flex items-center justify-center font-mono-tag text-xs font-bold">B</span>
                    <h3 class="text-sm font-bold text-zinc-950 uppercase tracking-wide">Rencana Periode & Ketentuan</h3>
                </div>
                <dl class="space-y-3 text-xs">
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">TANGGAL MULAI</dt>
                        <dd class="font-mono-tag font-bold text-zinc-900 text-right">{{ \Carbon\Carbon::parse($permohonan->tanggal_mulai_rencana)->format('d M Y') }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">TANGGAL SELESAI</dt>
                        <dd class="font-mono-tag font-bold text-zinc-900 text-right">{{ \Carbon\Carbon::parse($permohonan->tanggal_selesai_rencana)->format('d M Y') }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">STATUS KONVERSI</dt>
                        <dd class="font-mono-tag text-right font-semibold {{ $user->mahasiswaProfile->status_konversi ? 'text-indigo-600' : 'text-zinc-600' }}">
                            {{ $user->mahasiswaProfile->status_konversi ? 'YA (MIN 3 BULAN)' : 'TIDAK (MIN 2.5 BULAN)' }}
                        </dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">DEVICE PRIBADI</dt>
                        <dd class="font-medium text-zinc-900 text-right">{{ $user->mahasiswaProfile->device ?? 'Laptop Pribadi' }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">KEPEMILIKAN BPJS</dt>
                        <dd class="font-mono-tag text-zinc-900 text-right">{{ $user->mahasiswaProfile->punya_bpjs ? 'YA' : 'TIDAK' }}</dd>
                    </div>
                    <div class="flex justify-between py-1 border-b border-zinc-50">
                        <dt class="text-zinc-400 font-mono-tag">TANGGAL SUBMIT</dt>
                        <dd class="font-mono-tag text-zinc-900 text-right">{{ $permohonan->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Status Ujian Kompetensi --}}
        <div class="bg-white rounded-3xl p-7 border border-zinc-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-4 mb-5 border-b border-zinc-100">
                <div>
                    <h3 class="text-sm font-bold text-zinc-950 uppercase tracking-wide">Status Ujian Kompetensi</h3>
                    <p class="text-xs text-zinc-400 mt-0.5">Pantau hasil seleksi kompetensi awal secara berkala.</p>
                </div>
                <a href="{{ route('pendaftar.ujian.index') }}" class="text-xs font-mono-tag text-zinc-600 hover:text-zinc-950 font-bold underline">
                    Buka Halaman Ujian →
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Ujian Esai -->
                <div class="flex items-center justify-between p-4 border border-gray-100 rounded-2xl bg-gray-50">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-white rounded-xl shadow-sm flex items-center justify-center text-blue-600 font-bold">1</div>
                        <div>
                            <h4 class="font-bold text-gray-800 text-sm">Ujian Esai</h4>
                            <p class="text-xs text-gray-500">Mengukur kemampuan berpikir kritis.</p>
                        </div>
                    </div>
                    <div class="text-right">
                        @if($permohonan->status_ujian_esai === 'lulus')
                            <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">Lulus</span>
                            <p class="text-xs font-bold text-gray-800 mt-1">Nilai: {{ $permohonan->nilai_esai ?? '-' }}</p>
                        @elseif($permohonan->status_ujian_esai === 'gagal')
                            <span class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-full">Gagal</span>
                            <p class="text-xs font-bold text-gray-800 mt-1">Nilai: {{ $permohonan->nilai_esai ?? '-' }}</p>
                        @else
                            <a href="{{ route('pendaftar.ujian.index') }}" class="px-4 py-2 bg-blue-600 text-white text-xs font-bold rounded-lg hover:bg-blue-700">Kerjakan</a>
                        @endif
                    </div>
                </div>

                <!-- Ujian Tulis -->
                <div class="flex items-center justify-between p-4 border border-gray-100 rounded-2xl bg-gray-50">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-white rounded-xl shadow-sm flex items-center justify-center text-blue-600 font-bold">2</div>
                        <div>
                            <h4 class="font-bold text-gray-800 text-sm">Ujian Tulis</h4>
                            <p class="text-xs text-gray-500">Mengukur pemahaman dasar bidang.</p>
                        </div>
                    </div>
                    <div class="text-right">
                        @if($permohonan->status_ujian_tulis === 'lulus')
                            <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">Lulus</span>
                            <p class="text-xs font-bold text-gray-800 mt-1">Nilai: {{ $permohonan->nilai_tulis ?? '-' }}</p>
                        @elseif($permohonan->status_ujian_tulis === 'gagal')
                            <span class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-full">Gagal</span>
                            <p class="text-xs font-bold text-gray-800 mt-1">Nilai: {{ $permohonan->nilai_tulis ?? '-' }}</p>
                        @else
                            <a href="{{ route('pendaftar.ujian.index') }}" class="px-4 py-2 bg-blue-600 text-white text-xs font-bold rounded-lg hover:bg-blue-700">Kerjakan</a>
                        @endif
                    </div>
                </div>

                <!-- Interview -->
                <div class="flex items-center justify-between p-4 border border-gray-100 rounded-2xl bg-gray-50">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-white rounded-xl shadow-sm flex items-center justify-center text-blue-600 font-bold">3</div>
                        <div>
                            <h4 class="font-bold text-gray-800 text-sm">Wawancara Kurasi</h4>
                            <p class="text-xs text-gray-500">Wawancara akhir dengan Admin.</p>
                        </div>
                    </div>
                    <div class="text-right">
                        @if($permohonan->status_interview === 'lulus')
                            <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">Lulus</span>
                            <p class="text-xs font-bold text-gray-800 mt-1">Nilai: {{ $permohonan->nilai_interview ?? '-' }}</p>
                        @elseif($permohonan->status_interview === 'gagal')
                            <span class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-full">Gagal</span>
                            <p class="text-xs font-bold text-gray-800 mt-1">Nilai: {{ $permohonan->nilai_interview ?? '-' }}</p>
                        @else
                            <a href="{{ route('pendaftar.ujian.index') }}" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-bold rounded-lg hover:bg-gray-50">Lihat Kontak</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Notifikasi Status Peninjauan --}}
        @if($permohonan->status === \App\Enums\StatusPermohonan::Submitted || $permohonan->status === \App\Enums\StatusPermohonan::ReviewedByAdmin)
            <div class="p-5 rounded-2xl bg-zinc-900 text-white border border-zinc-800 flex items-start gap-4">
                <div class="w-8 h-8 rounded-xl bg-zinc-800 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                </div>
                <div>
                    <h4 class="text-xs font-bold font-mono-tag uppercase text-amber-300">Pemberitahuan Kurasi</h4>
                    <p class="text-xs text-zinc-300 mt-1 leading-relaxed">
                        Pengajuan Anda saat ini berada dalam antrean kurasi dan verifikasi dokumen oleh Admin BPS Kota Surabaya. Pembaruan status akan tercatat secara otomatis pada Applicant Pass ini.
                    </p>
                </div>
            </div>
        @elseif($permohonan->status === \App\Enums\StatusPermohonan::Rejected)
            <div class="p-5 rounded-2xl bg-rose-50 text-rose-900 border border-rose-200 flex items-start gap-4">
                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-sm shrink-0">
                    ✕
                </div>
                <div>
                    <h4 class="text-xs font-bold font-mono-tag uppercase text-rose-800">Permohonan Tidak Diterima</h4>
                    <p class="text-xs text-rose-700 mt-1 leading-relaxed">
                        Catatan Admin: {{ $permohonan->catatan_admin ?? $permohonan->catatan_superuser ?? 'Kapasitas kuota untuk jurusan terkait telah penuh atau berkas belum memenuhi kualifikasi.' }}
                    </p>
                </div>
            </div>
        @endif
    @endif

</div>
@endsection