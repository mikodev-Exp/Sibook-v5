@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Input Nilai Seleksi')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('superuser.ujian.index') }}"
           class="text-sm font-medium text-slate-600 theme-hover-text transition">
            &larr; Kembali ke Manajemen Ujian
        </a>
        <span class="px-3 py-1 rounded-full theme-soft text-xs font-semibold">
            Penilaian Seleksi
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Input Hasil Seleksi</p>
            <h1 class="text-2xl font-bold text-[#0F172A] tracking-tight">Input Nilai Ujian &amp; Wawancara</h1>
            <p class="text-sm text-slate-500 mt-1">
                Pendaftar: <span class="font-semibold text-[#0F172A]">{{ $permohonan->user->name ?? '-' }}</span>
            </p>
        </div>

        @if($permohonan->link_ujian)
            <div class="p-3 bg-[#F8FAFC] border border-slate-200 rounded-xl text-xs">
                <span class="text-slate-500 block mb-0.5">Paket TKD Terpasang</span>
                <a href="{{ $permohonan->link_ujian }}" target="_blank" rel="noopener noreferrer" class="font-semibold theme-text hover:underline">
                    Paket {{ $permohonan->link_ujian_slot ?? '-' }} &rarr;
                </a>
            </div>
        @endif
    </div>

    <form action="{{ route('superuser.ujian.update', $permohonan->id) }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-7">
        @csrf
        @method('PUT')

        <!-- 1. Tes Kemampuan Dasar -->
        @php
            $currentNilaiTkd = old('nilai_tkd', $permohonan->nilai_tulis ?? $permohonan->nilai_esai);
            $currentStatusTkd = old('status_ujian_tkd', $permohonan->status_ujian_tulis ?? 'pending');
        @endphp
        <div class="space-y-3">
            <h2 class="text-base font-bold text-[#0F172A] border-b border-slate-100 pb-2.5">1. Tes Kemampuan Dasar</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Nilai (0-100)</label>
                    <input type="number" name="nilai_tkd" min="0" max="100" value="{{ $currentNilaiTkd }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A]" placeholder="Contoh: 85">
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Status Kelulusan</label>
                    <select name="status_ujian_tkd" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] bg-white">
                        <option value="pending" {{ $currentStatusTkd == 'pending' ? 'selected' : '' }}>Pending (Belum Dinilai)</option>
                        <option value="lulus" {{ $currentStatusTkd == 'lulus' ? 'selected' : '' }}>Lulus</option>
                        <option value="gagal" {{ $currentStatusTkd == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 2. Wawancara -->
        <div class="space-y-3">
            <h2 class="text-base font-bold text-[#0F172A] border-b border-slate-100 pb-2.5">2. Wawancara</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Nilai (0-100)</label>
                    <input type="number" name="nilai_interview" min="0" max="100" value="{{ old('nilai_interview', $permohonan->nilai_interview) }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A]" placeholder="Contoh: 80">
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#0F172A] mb-1.5">Status Kelulusan</label>
                    <select name="status_interview" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] bg-white">
                        <option value="pending" {{ old('status_interview', $permohonan->status_interview) == 'pending' ? 'selected' : '' }}>Pending (Belum Dinilai)</option>
                        <option value="lulus" {{ old('status_interview', $permohonan->status_interview) == 'lulus' ? 'selected' : '' }}>Lulus</option>
                        <option value="gagal" {{ old('status_interview', $permohonan->status_interview) == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 border-t border-slate-100">
            <button type="submit" class="px-6 py-3 theme-btn-primary text-sm font-semibold rounded-xl">
                Simpan Hasil Seleksi
            </button>
        </div>
    </form>
</div>
@endsection
