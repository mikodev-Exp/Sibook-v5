@extends('layouts.role', ['role' => 'mahasiswa'])

@section('title', 'Perizinan Magang')

@section('content')
<div class="max-w-6xl mx-auto space-y-8">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Perizinan</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Pengajuan Izin Tidak Masuk</h1>
            <p class="text-sm text-slate-600 mt-1">Ajukan izin sakit atau keperluan mendesak dan pantau persetujuannya.</p>
        </div>

        {{-- Stat Chips --}}
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-slate-700 border border-slate-200">
                <strong class="text-[#0F172A]">{{ $totalIzin }}</strong> Total
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#ECFDF5] text-[#059669] font-semibold">
                {{ $disetujui }} Disetujui
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full theme-soft font-semibold">
                {{ $menunggu }} Menunggu
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-slate-200 text-[#0F172A] font-semibold">
                {{ $ditolak }} Ditolak
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Form Pengajuan Izin --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 lg:sticky lg:top-20">
                <div class="pb-4 mb-5 border-b border-slate-100">
                    <span class="text-xs font-semibold theme-text block mb-0.5">Formulir</span>
                    <h2 class="text-base font-bold text-[#0F172A]">Ajukan Izin</h2>
                </div>

                <form action="{{ route('mahasiswa.perizinan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', date('Y-m-d')) }}" required
                               class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A]">
                        @error('tanggal_mulai')
                            <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', date('Y-m-d')) }}" required
                               class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 text-[#0F172A]">
                        @error('tanggal_selesai')
                            <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Alasan Izin</label>
                        <textarea name="alasan" rows="3" required placeholder="Jelaskan alasan izin atau sakit secara jelas..."
                                  class="w-full text-sm border border-slate-200 rounded-xl p-3.5 text-[#0F172A] placeholder-slate-400">{{ old('alasan') }}</textarea>
                        @error('alasan')
<<<<<<< HEAD
                            <p class="text-[11px] text-rose-600 mt-1 font-mono-tag">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-mono-tag uppercase text-zinc-600 mb-1.5">Unggah Surat Bukti (PDF / Foto)</label>
                        <input type="file" name="bukti_file" accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full text-xs text-zinc-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-mono-tag file:font-semibold file:bg-zinc-100 file:text-zinc-800 hover:file:bg-zinc-200 cursor-pointer">
                        <p class="text-[11px] font-mono-tag text-zinc-400 mt-1">MAKS. 5MB (PDF, PNG, JPG)</p>
                        @error('bukti_file')
                            <p class="text-[11px] text-rose-600 mt-1 font-mono-tag">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tautan Dokumen Eksternal -->
                    <!--<div class="pt-1">
                        <label class="block text-xs font-mono-tag uppercase text-zinc-600 mb-1.5">Atau Tautan Dokumen Eksternal</label>
                        <input type="url" name="url_bukti" value="{{ old('url_bukti') }}" placeholder="https://drive.google.com/..."
                               class="w-full text-xs font-mono-tag border border-zinc-200 rounded-xl px-3.5 py-2.5 text-zinc-900 placeholder-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-950">
                        @error('url_bukti')
                            <p class="text-[11px] text-rose-600 mt-1 font-mono-tag">{{ $message }}</p>
=======
                            <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
>>>>>>> 2474936418cf3ae2fbc180b11425a0b0879b6927
                        @enderror
                    </div>-->

                    <button type="submit"
                            class="w-full py-3 px-4 theme-btn-primary text-sm font-semibold rounded-xl">
                        Kirim Pengajuan Izin
                    </button>
                </form>
            </div>
        </div>

        {{-- Tabel Riwayat Izin --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
                <div class="p-5 sm:p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-[#0F172A]">Riwayat Pengajuan Izin</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar permohonan izin Anda.</p>
                    </div>
                </div>

                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold uppercase tracking-wider bg-[#F8FAFC]">
                                <th class="py-3.5 px-5">Periode</th>
                                <th class="py-3.5 px-4">Alasan</th>
                                <th class="py-3.5 px-3">Bukti</th>
                                <th class="py-3.5 px-5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($perizinans as $item)
                                @php
                                    $status = $item->status?->value ?? (string) $item->status;
                                    $badge = match($status) {
                                        'approved' => 'bg-[#ECFDF5] text-[#059669]',
                                        'rejected' => 'bg-slate-200 text-[#0F172A]',
                                        default => 'theme-soft',
                                    };
                                    $label = match($status) {
                                        'approved' => 'Disetujui',
                                        'rejected' => 'Ditolak',
                                        default => 'Menunggu',
                                    };
                                @endphp
                                <tr class="hover:bg-[#F8FAFC] transition">
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <div class="font-semibold text-[#0F172A]">
                                            {{ \Carbon\Carbon::parse($item->tanggal_mulai)->isoFormat('D MMM Y') }}
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            s/d {{ \Carbon\Carbon::parse($item->tanggal_selesai)->isoFormat('D MMM Y') }}
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 max-w-xs">
                                        <p class="text-sm text-slate-700 line-clamp-2 leading-relaxed" title="{{ $item->alasan }}">{{ $item->alasan }}</p>
                                        @if($item->catatan)
                                            <p class="text-xs text-slate-500 mt-1">Catatan: {{ $item->catatan }}</p>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        @if($item->url_bukti)
                                            <a href="{{ $item->url_bukti }}" target="_blank" rel="noopener noreferrer"
                                               class="text-xs font-semibold theme-text hover:underline">
                                                Lihat Bukti
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                            {{ $label }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-500 text-sm">
                                        Belum ada pengajuan izin.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($perizinans->hasPages())
                    <div class="p-4 sm:p-5 border-t border-slate-100 mt-auto bg-[#F8FAFC]">
                        {{ $perizinans->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>

</div>
@endsection
