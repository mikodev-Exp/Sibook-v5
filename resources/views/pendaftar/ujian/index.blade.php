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
        <div class="p-4 bg-green-100 border border-green-300 text-green-800 rounded-xl text-sm font-bold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-red-100 border border-red-300 text-red-800 rounded-xl text-sm font-bold">{{ session('error') }}</div>
    @endif

    {{-- Header Halaman --}}
    <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Seleksi Peserta</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Ujian &amp; Wawancara Seleksi</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-xl leading-relaxed">
                Selesaikan 3 tahapan seleksi berikut untuk penilaian kelayakan magang di BPS Kota Surabaya.
            </p>
        </div>

        <div class="p-4 bg-[#F8FAFC] border border-slate-200 rounded-xl text-left md:text-center min-w-[140px]">
            <span class="block text-xs text-slate-500 mb-1">Status Akses</span>
            @if($permohonan->token_verified_at)
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 border border-green-200">TERBUKA</span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-700 border border-yellow-200">TERKUNCI</span>
            @endif
        </div>
    </div>

    {{-- KONDISI 1: JIKA TOKEN BELUM DIMASUKKAN --}}
    @if(!$permohonan->token_verified_at)
        <div class="bg-white rounded-2xl p-12 text-center border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <h2 class="text-2xl font-bold text-[#0F172A] mb-2">Akses Ujian Terkunci</h2>
            <p class="text-slate-500 text-sm mb-8 max-w-md mx-auto">Silakan masukkan 6 digit token yang telah diberikan oleh Admin saat Anda datang ke kantor BPS.</p>
            
            <form action="{{ route('pendaftar.ujian.verify') }}" method="POST" class="max-w-xs mx-auto flex gap-2">
                @csrf
                <input type="text" name="token" required placeholder="XXXXXX" maxlength="6" class="w-full bg-white border border-slate-300 text-slate-900 text-center text-xl font-mono tracking-widest rounded-lg py-3 focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-bold px-6 rounded-lg transition-colors">Buka</button>
            </form>
            <p class="text-xs text-slate-400 mt-4">Belum punya token? Hubungi Admin di WA.</p>
        </div>
    
    {{-- KONDISI 2: JIKA TOKEN SUDAH DIMASUKKAN (TAMPILKAN 3 KARTU) --}}
    @else
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- 1. Ujian Esai -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between">
                <div class="p-6 flex-1">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-semibold text-slate-500">Tahap 1</span>
                        @if($permohonan->status_ujian_esai === 'lulus')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus</span>
                        @elseif($permohonan->status_ujian_esai === 'gagal')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Gagal</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Menunggu</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A] mb-2">Ujian Esai</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Penilaian kemampuan analisis masalah, pemahaman tugas, dan motivasi mengikuti program magang.
                    </p>
                </div>
                <div class="p-5 bg-[#F8FAFC] border-t border-slate-100">
                    <a href="{{ $gformEsai }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center w-full px-4 py-2.5 theme-btn-primary text-sm font-semibold rounded-xl">
                        Buka Formulir Ujian Esai
                    </a>
                </div>
            </div>

            <!-- 2. Ujian Tulis -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between">
                <div class="p-6 flex-1">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-semibold text-slate-500">Tahap 2</span>
                        @if($permohonan->status_ujian_tulis === 'lulus')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus</span>
                        @elseif($permohonan->status_ujian_tulis === 'gagal')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Gagal</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Menunggu</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A] mb-2">Ujian Tulis</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Tes logika dasar, dasar statistika, dan pengetahuan umum mengenai pengolahan data.
                    </p>
                </div>
                <div class="p-5 bg-[#F8FAFC] border-t border-slate-100">
                    <a href="{{ $gformTulis }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center w-full px-4 py-2.5 theme-btn-primary text-sm font-semibold rounded-xl">
                        Buka Formulir Ujian Tulis
                    </a>
                </div>
            </div>

            <!-- 3. Wawancara -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between">
                <div class="p-6 flex-1">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-semibold text-slate-500">Tahap 3</span>
                        @if($permohonan->status_interview === 'lulus')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus</span>
                        @elseif($permohonan->status_interview === 'gagal')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Gagal</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium theme-soft">Dijadwalkan</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A] mb-2">Wawancara</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Sesi wawancara singkat bersama tim pembimbing BPS untuk penyesuaian bidang kerja dan jadwal magang.
                    </p>
                </div>
                <div class="p-5 bg-[#F8FAFC] border-t border-slate-100 text-sm">
                    <span class="block text-xs font-semibold text-slate-500 mb-2">Kontak Admin (WhatsApp):</span>
                    <div class="space-y-2">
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