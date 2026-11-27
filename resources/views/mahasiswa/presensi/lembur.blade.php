@extends('layouts.role', ['role' => 'mahasiswa'])

@section('title', 'Presensi Lembur Magang')

@section('content')
<div class="max-w-6xl mx-auto space-y-8">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-mono-tag text-zinc-400 uppercase tracking-widest mb-1">
                <span>OVERTIME PROTOCOL</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-zinc-950 tracking-tight">Presensi Lembur Magang</h1>
            <p class="text-xs text-zinc-500 mt-0.5">Catat penugasan lembur di luar jam kerja reguler dan unggah bukti pendukung.</p>
        </div>

        {{-- Stat Chips --}}
        <div class="flex flex-wrap items-center gap-2.5 font-mono-tag text-xs">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white text-zinc-800 border border-zinc-200 shadow-xs">
                <span class="font-bold text-zinc-950">{{ $totalSesiLembur }}</span> TOTAL SESI
            </span>
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                <span class="font-bold">{{ intdiv($totalMenitLembur, 60) }}j {{ $totalMenitLembur % 60 }}m</span> TOTAL WAKTU
            </span>
            @if($lemburAktif)
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-50 text-amber-800 border border-amber-300 animate-pulse">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>LEMBUR AKTIF</span>
                </span>
            @else
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200">
                    <span>STATUS: STANDBY</span>
                </span>
            @endif
        </div>
    </div>

    {{-- KARTU INTERAKTIF: FORM MULAI ATAU SELESAI LEMBUR --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Kolom Kiri: Form Aksi Lembur --}}
        <div class="lg:col-span-1">
            @if($lemburAktif)
                {{-- SESI LEMBUR AKTIF - FORM CHECKOUT DENGAN LINK GDRIVE --}}
                <div class="bg-white rounded-3xl border-2 border-amber-300 p-7 shadow-md relative overflow-hidden">
                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-amber-100 rounded-full blur-2xl pointer-events-none"></div>

                    <div class="flex items-center justify-between pb-4 mb-5 border-b border-amber-100">
                        <div>
                            <span class="text-[10px] font-mono-tag text-amber-600 uppercase tracking-widest block mb-0.5">ACTIVE SESSION</span>
                            <h2 class="text-base font-extrabold text-zinc-950 tracking-tight">Presensi Pulang Lembur</h2>
                        </div>
                        <span class="w-3 h-3 rounded-full bg-amber-500 animate-ping"></span>
                    </div>

                    <div class="space-y-3 p-4 bg-amber-50/70 rounded-2xl border border-amber-200/80 text-xs font-mono-tag mb-5">
                        <div>
                            <span class="text-zinc-400 block text-[10px]">TIM PENUGASAN:</span>
                            <span class="font-bold text-zinc-900">{{ $lemburAktif->tim }}</span>
                        </div>
                        <div>
                            <span class="text-zinc-400 block text-[10px]">ALASAN LEMBUR:</span>
                            <span class="text-zinc-800 font-sans text-xs leading-relaxed">{{ $lemburAktif->alasan }}</span>
                        </div>
                        <div>
                            <span class="text-zinc-400 block text-[10px]">WAKTU MULAI:</span>
                            <span class="font-bold text-emerald-700">{{ $lemburAktif->waktu_mulai->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                    </div>

                    <form action="{{ route('mahasiswa.presensi-lembur.selesai', $lemburAktif->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-mono-tag uppercase text-zinc-700 mb-1.5 font-bold">
                                Tautan Bukti Foto (Link Google Drive) <span class="text-rose-500">*</span>
                            </label>
                            <input type="url" name="link_bukti_foto" required
                                   value="{{ old('link_bukti_foto') }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full text-xs font-mono-tag border border-zinc-200 rounded-xl px-3.5 py-2.5 text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-950">
                            <p class="text-[11px] font-mono-tag text-zinc-400 mt-1">Unggah dokumentasi foto kegiatan lembur ke Google Drive dan tempelkan tautan yang dapat diakses di sini.</p>
                            @error('link_bukti_foto')
                                <p class="text-[11px] text-rose-600 mt-1 font-mono-tag">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-mono-tag font-bold rounded-xl transition shadow-md flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>PRESENSI PULANG LEMBUR</span>
                        </button>
                    </form>
                </div>
            @else
                {{-- FORM MULAI PRESENSI LEMBUR --}}
                <div class="bg-white rounded-3xl border border-zinc-200/80 p-7 shadow-sm sticky top-20">
                    <div class="flex items-center justify-between pb-4 mb-5 border-b border-zinc-100">
                        <div>
                            <span class="text-[10px] font-mono-tag text-zinc-400 uppercase tracking-widest block mb-0.5">NEW OVERTIME</span>
                            <h2 class="text-base font-extrabold text-zinc-950 tracking-tight">Presensi Mulai Lembur</h2>
                        </div>
                        <span class="text-xs font-mono-tag text-zinc-400">[IN CHECK]</span>
                    </div>

                    <form action="{{ route('mahasiswa.presensi-lembur.mulai') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-mono-tag uppercase text-zinc-600 mb-1.5">
                                Tim / Divisi Penugasan <span class="text-rose-500">*</span>
                            </label>
                            <select name="tim" required
                                    class="w-full text-xs font-mono-tag border border-zinc-200 rounded-xl px-3.5 py-2.5 text-zinc-900 focus:outline-none focus:ring-1 focus:ring-zinc-950 bg-white">
                                <option value="">-- Pilih Tim / Divisi --</option>
                                @foreach($timOptions as $tim)
                                    <option value="{{ $tim }}" {{ old('tim') === $tim ? 'selected' : '' }}>{{ $tim }}</option>
                                @endforeach
                            </select>
                            @error('tim')
                                <p class="text-[11px] text-rose-600 mt-1 font-mono-tag">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-mono-tag uppercase text-zinc-600 mb-1.5">
                                Alasan &amp; Uraian Lembur <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan" rows="4" required
                                      placeholder="Jelaskan penugasan lembur yang dikerjakan, target output, atau koordinasi tim..."
                                      class="w-full text-xs border border-zinc-200 rounded-xl p-3.5 text-zinc-900 placeholder-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-950 leading-relaxed">{{ old('alasan') }}</textarea>
                            @error('alasan')
                                <p class="text-[11px] text-rose-600 mt-1 font-mono-tag">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="p-3 bg-zinc-50 rounded-xl border border-zinc-100 text-[11px] font-mono-tag text-zinc-500">
                            Waktu mulai lembur akan dicatat otomatis secara real-time saat Anda menekan tombol di bawah.
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-mono-tag font-semibold rounded-xl transition shadow-sm hover:shadow flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>PRESENSI MULAI LEMBUR</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Tabel Riwayat Presensi Lembur --}}
        <div class="lg:col-span-2">
            <div id="riwayat-lembur-container"
                 data-async-container
                 @click="SiBookAsync.handleClick($event, 'riwayat-lembur-container')"
                 class="bg-white rounded-3xl border border-zinc-200/80 shadow-sm overflow-hidden flex flex-col min-h-[500px]">
                
                <div class="p-6 sm:p-8 border-b border-zinc-100 flex flex-col sm:flex-row justify-between sm:items-center gap-4">
                    <div>
                        <span class="text-[10px] font-mono-tag text-zinc-400 uppercase tracking-widest block mb-0.5">OVERTIME LOGS</span>
                        <h2 class="text-base font-extrabold text-zinc-950 tracking-tight">Riwayat Presensi Lembur</h2>
                    </div>

                    {{-- Filter Rentang Waktu --}}
                    <form method="GET" action="{{ route('mahasiswa.presensi-lembur.index') }}"
                          @submit.prevent="SiBookAsync.handleFormSubmit($event, 'riwayat-lembur-container')"
                          class="flex flex-wrap items-center gap-2 font-mono-tag text-xs">
                        <div class="flex items-center gap-1.5 bg-zinc-50 border border-zinc-200/80 px-2 py-1 rounded-xl">
                            <span class="text-[10px] text-zinc-400 uppercase font-semibold">Rentang:</span>
                            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}"
                                   @change="SiBookAsync.handleFormSubmit($event, 'riwayat-lembur-container')"
                                   class="text-xs border-0 bg-transparent p-0 text-zinc-800 focus:ring-0">
                            <span class="text-zinc-400 text-xs">s/d</span>
                            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}"
                                   @change="SiBookAsync.handleFormSubmit($event, 'riwayat-lembur-container')"
                                   class="text-xs border-0 bg-transparent p-0 text-zinc-800 focus:ring-0">
                        </div>
                        @if(request('tanggal_dari') || request('tanggal_sampai'))
                            <a href="{{ route('mahasiswa.presensi-lembur.index') }}" class="text-xs text-rose-500 hover:text-rose-700 underline font-semibold ml-1">RESET</a>
                        @endif
                    </form>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse text-xs font-mono-tag">
                        <thead>
                            <tr class="border-b border-zinc-100 text-zinc-400 uppercase tracking-wider bg-zinc-50/50">
                                <th class="py-3.5 px-6">Tanggal &amp; Waktu</th>
                                <th class="py-3.5 px-4">Tim &amp; Alasan</th>
                                <th class="py-3.5 px-3">Durasi</th>
                                <th class="py-3.5 px-3">Bukti Foto</th>
                                <th class="py-3.5 px-6 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 text-zinc-800 font-sans">
                            @forelse($riwayatLembur as $item)
                                @php
                                    $badge = match($item->status) {
                                        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'aktif'   => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default   => 'bg-zinc-100 text-zinc-700 border-zinc-200',
                                    };
                                @endphp
                                <tr class="hover:bg-zinc-50/60 transition">
                                    <td class="py-4 px-6 whitespace-nowrap font-mono-tag">
                                        <div class="font-bold text-zinc-950 text-xs">
                                            {{ \Carbon\Carbon::parse($item->tanggal)->isoFormat('D MMM Y') }}
                                        </div>
                                        <div class="text-[11px] text-zinc-400 mt-0.5">
                                            {{ $item->waktu_mulai ? $item->waktu_mulai->format('H:i') : '-' }} s/d {{ $item->waktu_selesai ? $item->waktu_selesai->format('H:i') : 'Berjalan' }}
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 max-w-xs">
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-mono-tag bg-zinc-100 text-zinc-700 font-semibold mb-1">
                                            {{ $item->tim }}
                                        </span>
                                        <p class="text-xs text-zinc-800 line-clamp-2 leading-relaxed" title="{{ $item->alasan }}">{{ $item->alasan }}</p>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap font-mono-tag">
                                        @if($item->durasi_menit)
                                            <span class="font-bold text-zinc-900">{{ intdiv($item->durasi_menit, 60) }}j {{ $item->durasi_menit % 60 }}m</span>
                                        @else
                                            <span class="text-amber-600 font-medium">Berjalan...</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap font-mono-tag">
                                        @if($item->link_bukti_foto)
                                            <a href="{{ $item->link_bukti_foto }}" target="_blank"
                                               class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
                                                <span>FOTO GDRIVE</span>
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            </a>
                                        @else
                                            <span class="text-xs text-zinc-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right whitespace-nowrap font-mono-tag">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $badge }}">
                                            {{ strtoupper($item->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-14 text-center">
                                        <div class="flex flex-col items-center justify-center text-zinc-400 font-mono-tag">
                                            <p class="text-xs font-bold text-zinc-600">// BELUM ADA RIWAYAT LEMBUR</p>
                                            <p class="text-[11px] text-zinc-400 mt-1">Gunakan formulir presensi mulai lembur di sebelah kiri saat bertugas lembur.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($riwayatLembur->hasPages())
                    <div class="p-5 border-t border-zinc-100 mt-auto bg-zinc-50/50">
                        {{ $riwayatLembur->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection
