@extends('layouts.role', ['role' => 'pendaftar'])

@section('title', 'Ujian Seleksi Magang')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Navigasi Atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('pendaftar.dashboard') }}"
           class="text-sm font-medium text-slate-600 theme-hover-text transition">
            &larr; Kembali ke Status Pendaftaran
        </a>
        <span class="px-3 py-1 rounded-full theme-soft text-xs font-semibold">
            Tahap Seleksi
        </span>
    </div>

    {{-- Notifikasi --}}
    @if(session('success'))
        <div class="p-4 bg-[#ECFDF5] border border-[#059669]/20 text-[#059669] rounded-2xl text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-white border border-slate-300 border-l-4 border-l-[#0F172A] text-[#0F172A] rounded-2xl text-sm font-medium">{{ session('error') }}</div>
    @endif

    {{-- Header Halaman --}}
    <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Seleksi Peserta</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Tes Kemampuan Dasar &amp; Wawancara</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-xl leading-relaxed">
                Selesaikan 2 tahapan seleksi berikut untuk penilaian kelayakan magang di BPS Kota Surabaya.
            </p>
        </div>

        <div class="p-4 bg-[#F8FAFC] border border-slate-200 rounded-xl text-left md:text-center min-w-[140px]">
            <span class="block text-xs text-slate-500 mb-1">Status Akses</span>
            @if($permohonan && $permohonan->token_verified_at)
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Terbuka</span>
            @else
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold theme-soft">Terkunci</span>
            @endif
        </div>
    </div>

    {{-- KONDISI 1: JIKA TOKEN BELUM DIMASUKKAN --}}
    @if(!$permohonan || !$permohonan->token_verified_at)
        <div class="bg-white rounded-2xl p-8 sm:p-12 text-center border border-slate-200">
            <div class="w-16 h-16 theme-soft rounded-2xl flex items-center justify-center mx-auto mb-5">
                <svg class="w-8 h-8 theme-text" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-[#0F172A] mb-2">Akses Ujian Terkunci</h2>
            <p class="text-slate-600 text-sm mb-7 max-w-md mx-auto leading-relaxed">
                Masukkan 6 digit token ujian yang diberikan oleh petugas saat Anda mengikuti seleksi di kantor BPS Kota Surabaya.
            </p>

            <form action="{{ route('pendaftar.ujian.verify') }}" method="POST" class="max-w-xs mx-auto flex gap-2.5">
                @csrf
                <input type="text" name="token" required placeholder="XXXXXX" maxlength="6" inputmode="numeric"
                       class="w-full bg-white border border-slate-200 text-[#0F172A] text-center text-xl font-mono tracking-widest rounded-xl py-2.5">
                <button type="submit" class="theme-btn-primary font-semibold px-6 rounded-xl text-sm shrink-0">Buka</button>
            </form>
            <p class="text-xs text-slate-500 mt-4">Belum memiliki token? Silakan hubungi Admin melalui WhatsApp resmi.</p>
        </div>

    {{-- KONDISI 2: JIKA TOKEN SUDAH DIMASUKKAN (TAMPILKAN 2 KARTU) --}}
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- 1. Tes Kemampuan Dasar -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between">
                <div class="p-6 flex-1">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-semibold text-slate-500">Tahap 1</span>
                        @if($permohonan->status_ujian_tulis === 'lulus')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus</span>
                        @elseif($permohonan->status_ujian_tulis === 'gagal')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Gagal</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Menunggu</span>
                        @endif
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#0F172A] mb-2">Tes Kemampuan Dasar</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Tes logika dasar, pemahaman analisis masalah, dasar statistika, dan pengetahuan umum mengenai pengolahan data.
                    </p>
                </div>
                <div class="p-5 bg-[#F8FAFC] border-t border-slate-100">
                    @if($linkTkd)
                        <a href="{{ $linkTkd }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center w-full px-4 py-2.5 theme-btn-primary text-sm font-semibold rounded-xl">
                            Buka Tes Kemampuan Dasar
                        </a>
                    @else
                        <div class="w-full px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-xs sm:text-sm font-medium text-center">
                            Tautan ujian belum diatur oleh Admin.
                        </div>
                    @endif
                </div>
            </div>

            <!-- 2. Wawancara -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between">
                <div class="p-6 flex-1">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-semibold text-slate-500">Tahap 2</span>
                        @if($permohonan->status_interview === 'lulus')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus</span>
                        @elseif($permohonan->status_interview === 'gagal')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Gagal</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium theme-soft">Dijadwalkan</span>
                        @endif
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#0F172A] mb-2">Wawancara</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Sesi wawancara singkat bersama tim pembimbing BPS untuk penyesuaian bidang kerja dan jadwal magang.
                    </p>
                </div>
                <div class="p-5 bg-[#F8FAFC] border-t border-slate-100 text-sm">
                    <span class="block text-xs font-semibold text-slate-500 mb-2">Kontak Admin (WhatsApp):</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <a href="https://wa.me/62812345678" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-slate-300 text-xs font-medium text-[#0F172A] transition">
                            <span>Admin BPS 1</span>
                            <span class="theme-text">Hubungi &rarr;</span>
                        </a>
                        <a href="https://wa.me/62812345679" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-slate-300 text-xs font-medium text-[#0F172A] transition">
                            <span>Admin BPS 2</span>
                            <span class="theme-text">Hubungi &rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
