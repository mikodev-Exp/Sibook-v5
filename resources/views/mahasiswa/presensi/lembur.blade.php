@extends('layouts.role', ['role' => 'mahasiswa'])

@section('title', 'Presensi Lembur Magang')

@section('content')
<div class="max-w-6xl mx-auto space-y-8">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Presensi Lembur</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Presensi Lembur Magang</h1>
            <p class="text-sm text-slate-600 mt-0.5">Catat kegiatan lembur di luar jam kerja reguler dan unggah bukti foto.</p>
        </div>

        {{-- Stat Chips --}}
        <div class="flex flex-wrap items-center gap-2.5 text-xs font-medium">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-slate-700 border border-slate-200">
                <strong class="text-[#0F172A]">{{ $totalSesiLembur }}</strong> Total Sesi
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full theme-soft font-semibold">
                {{ intdiv($totalMenitLembur, 60) }}j {{ $totalMenitLembur % 60 }}m Total Waktu
            </span>
            @if($lemburAktif)
                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[#ECFDF5] text-[#059669] font-semibold">
                    Lembur Berjalan
                </span>
            @else
                <span class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-600">
                    Tidak Ada Sesi Aktif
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
                <div class="bg-white rounded-2xl border-2 theme-border p-6">
                    <div class="pb-4 mb-4 border-b border-slate-100">
                        <span class="text-xs font-semibold theme-text block mb-0.5">Sesi Berjalan</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Presensi Pulang Lembur</h2>
                    </div>

                    <div class="space-y-3 p-4 theme-soft rounded-xl border theme-border-soft text-sm mb-5">
                        <div>
                            <span class="text-slate-500 block text-xs">Tim Penugasan</span>
                            <span class="font-semibold text-[#0F172A]">{{ $lemburAktif->tim }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-xs">Alasan Lembur</span>
                            <span class="text-slate-700 text-sm leading-relaxed">{{ $lemburAktif->alasan }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-xs">Waktu Mulai</span>
                            <span class="font-semibold text-[#059669]">{{ $lemburAktif->waktu_mulai->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                    </div>

                    <form action="{{ route('mahasiswa.presensi-lembur.selesai', $lemburAktif->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Tautan Bukti Foto (Google Drive) *
                            </label>
                            <input type="url" name="link_bukti_foto" required
                                   value="{{ old('link_bukti_foto') }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A]">
                            <p class="text-xs text-slate-500 mt-1">Unggah dokumentasi kegiatan lembur ke Google Drive lalu tempelkan tautannya di sini.</p>
                            @error('link_bukti_foto')
                                <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 theme-btn-primary text-sm font-semibold rounded-xl">
                            Selesaikan Presensi Lembur
                        </button>
                    </form>
                </div>
            @else
                {{-- FORM MULAI PRESENSI LEMBUR --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-6 lg:sticky lg:top-20">
                    <div class="pb-4 mb-5 border-b border-slate-100">
                        <span class="text-xs font-semibold theme-text block mb-0.5">Mulai Baru</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Presensi Mulai Lembur</h2>
                    </div>

                    <form action="{{ route('mahasiswa.presensi-lembur.mulai') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Tim / Divisi Penugasan *
                            </label>
                            <select name="tim" required
                                    class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A] bg-white">
                                <option value="">-- Pilih Tim / Divisi --</option>
                                @foreach($timOptions as $tim)
                                    <option value="{{ $tim }}" {{ old('tim') === $tim ? 'selected' : '' }}>{{ $tim }}</option>
                                @endforeach
                            </select>
                            @error('tim')
                                <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Alasan &amp; Uraian Lembur *
                            </label>
                            <textarea name="alasan" rows="4" required
                                      placeholder="Jelaskan tugas lembur yang dikerjakan..."
                                      class="w-full text-sm border border-slate-200 rounded-xl p-3.5 text-[#0F172A] placeholder-slate-400 leading-relaxed">{{ old('alasan') }}</textarea>
                            @error('alasan')
                                <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="p-3 bg-[#F8FAFC] rounded-xl border border-slate-200 text-xs text-slate-600">
                            Waktu mulai lembur dicatat otomatis saat Anda menekan tombol di bawah.
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 theme-btn-primary text-sm font-semibold rounded-xl">
                            Mulai Presensi Lembur
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Tabel Riwayat Presensi Lembur --}}
        <div class="lg:col-span-2">
            <div id="riwayat-lembur-container"
                 data-async-container
                 @click="MagistraAsync.handleClick($event, 'riwayat-lembur-container')"
                 class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">

                <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row justify-between sm:items-center gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-[#0F172A]">Riwayat Presensi Lembur</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Catatan sesi lembur Anda.</p>
                    </div>

                    {{-- Filter Rentang Waktu --}}
                    <form method="GET" action="{{ route('mahasiswa.presensi-lembur.index') }}"
                          @submit.prevent="MagistraAsync.handleFormSubmit($event, 'riwayat-lembur-container')"
                          class="flex flex-wrap items-center gap-2 text-xs">
                        <div class="flex items-center gap-1.5 bg-[#F8FAFC] border border-slate-200 px-3 py-1.5 rounded-xl">
                            <span class="text-slate-500 font-medium">Rentang:</span>
                            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}"
                                   @change="MagistraAsync.handleFormSubmit($event, 'riwayat-lembur-container')"
                                   class="text-xs border-0 bg-transparent p-0 text-[#0F172A] focus:ring-0">
                            <span class="text-slate-400">s/d</span>
                            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}"
                                   @change="MagistraAsync.handleFormSubmit($event, 'riwayat-lembur-container')"
                                   class="text-xs border-0 bg-transparent p-0 text-[#0F172A] focus:ring-0">
                        </div>
                        @if(request('tanggal_dari') || request('tanggal_sampai'))
                            <a href="{{ route('mahasiswa.presensi-lembur.index') }}" class="text-xs theme-text hover:underline font-semibold ml-1">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold uppercase tracking-wider bg-[#F8FAFC]">
                                <th class="py-3.5 px-5">Tanggal &amp; Waktu</th>
                                <th class="py-3.5 px-4">Tim &amp; Alasan</th>
                                <th class="py-3.5 px-3">Durasi</th>
                                <th class="py-3.5 px-3">Bukti</th>
                                <th class="py-3.5 px-5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($riwayatLembur as $item)
                                @php
                                    $badge = match($item->status) {
                                        'selesai' => 'bg-[#ECFDF5] text-[#059669]',
                                        'aktif'   => 'theme-soft',
                                        default   => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <tr class="hover:bg-[#F8FAFC] transition">
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <div class="font-semibold text-[#0F172A]">
                                            {{ \Carbon\Carbon::parse($item->tanggal)->isoFormat('D MMM Y') }}
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            {{ $item->waktu_mulai ? $item->waktu_mulai->format('H:i') : '-' }} s/d {{ $item->waktu_selesai ? $item->waktu_selesai->format('H:i') : 'Berjalan' }}
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 max-w-xs">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs theme-soft font-medium mb-1">
                                            {{ $item->tim }}
                                        </span>
                                        <p class="text-sm text-slate-700 line-clamp-2 leading-relaxed" title="{{ $item->alasan }}">{{ $item->alasan }}</p>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        @if($item->durasi_menit)
                                            <span class="font-semibold text-[#0F172A]">{{ intdiv($item->durasi_menit, 60) }}j {{ $item->durasi_menit % 60 }}m</span>
                                        @else
                                            <span class="theme-text font-medium">Berjalan...</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        @if($item->link_bukti_foto)
                                            <a href="{{ $item->link_bukti_foto }}" target="_blank" rel="noopener noreferrer"
                                               class="text-xs font-semibold theme-text hover:underline">
                                                Lihat Bukti
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                            {{ ucfirst($item->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-500 text-sm">
                                        Belum ada riwayat presensi lembur.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($riwayatLembur->hasPages())
                    <div class="p-4 sm:p-5 border-t border-slate-100 mt-auto bg-[#F8FAFC]">
                        {{ $riwayatLembur->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection
