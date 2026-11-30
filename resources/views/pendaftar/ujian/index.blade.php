@extends('layouts.role', ['role' => 'pendaftar'])

@section('title', 'Ujian Kompetensi')

@section('content')
<div class="max-w-6xl mx-auto space-y-8">
    
    <!-- Header -->
    <div class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Evaluasi Kompetensi</h1>
            <p class="text-sm text-gray-500 mt-2 max-w-xl">Selesaikan tahapan ujian terpadu. Masukkan token akses yang diberikan via WhatsApp untuk membuka lembar ujian dan menjadwalkan wawancara.</p>
        </div>
        <div class="text-right">
            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">Status Pass</span>
            @if($permohonan->token_verified_at)
                <span class="px-4 py-2 bg-green-50 text-green-700 border border-green-200 rounded-lg font-bold text-sm">UNLOCKED</span>
            @else
                <span class="px-4 py-2 bg-yellow-50 text-yellow-700 border border-yellow-200 rounded-lg font-bold text-sm">LOCKED</span>
            @endif
        </div>
    </div>

    <!-- Notifikasi -->
    @if(session('success'))
        <div class="p-4 bg-green-100 border border-green-300 text-green-800 rounded-xl text-sm font-bold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-red-100 border border-red-300 text-red-800 rounded-xl text-sm font-bold">{{ session('error') }}</div>
    @endif

    <!-- Jika Belum Verifikasi Token -->
    @if(!$permohonan->token_verified_at)
        <div class="bg-gray-900 rounded-2xl p-12 text-center shadow-2xl relative overflow-hidden">
            <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 20px 20px;"></div>
            <div class="relative z-10">
                <div class="w-20 h-20 bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-6 border border-gray-700">
                    <svg class="w-10 h-10 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <h2 class="text-2xl font-bold text-white mb-2">Akses Ujian Terkunci</h2>
                <p class="text-gray-400 text-sm mb-8 max-w-md mx-auto">Silakan masukkan 6 digit token yang telah dikirimkan oleh Admin melalui WhatsApp.</p>
                
                <form action="{{ route('pendaftar.ujian.verify') }}" method="POST" class="max-w-xs mx-auto flex gap-2">
                    @csrf
                    <input type="text" name="token" required placeholder="XXXXXX" maxlength="6" class="w-full bg-gray-800 border border-gray-600 text-white text-center text-xl font-mono tracking-widest rounded-lg py-3 focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500">
                    <button type="submit" class="bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold px-6 rounded-lg transition-colors">Buka</button>
                </form>
                <p class="text-xs text-gray-500 mt-4">Belum punya token? Hubungi Admin di WA.</p>
            </div>
        </div>
    @else
        <!-- Jika Token Valid: Tampilkan Ujian Gabungan -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Card 1: Ujian Tulis & Esai (GForm) -->
            <div class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <div class="flex justify-between items-start mb-6">
                        <div class="w-12 h-12 bg-gray-900 text-yellow-500 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </div>
                        <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">TERBUKA</span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Ujian Kompetensi (Esai & Tulis)</h3>
                    <p class="text-sm text-gray-500 leading-relaxed mb-6">
                        Evaluasi nalar kritis, kemampuan analisis masalah, dan pengukuran komprehensif logika matematika. Ujian ini dikerjakan secara terintegrasi melalui Google Form.
                    </p>
                </div>
                <a href="{{ $gformEsai }}" target="_blank" class="w-full py-3 bg-gray-900 hover:bg-black text-white text-sm font-bold rounded-xl text-center flex items-center justify-center gap-2 transition-colors">
                    Buka Lembar Ujian
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                </a>
            </div>

            <!-- Card 2: Wawancara Kurasi -->
            <div class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <div class="flex justify-between items-start mb-6">
                        <div class="w-12 h-12 bg-gray-900 text-yellow-500 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        </div>
                        <span class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold rounded-full">JADWAL</span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Wawancara Kurasi</h3>
                    <p class="text-sm text-gray-500 leading-relaxed mb-6">
                        Sesi wawancara langsung dengan kurator untuk penentuan penempatan divisi dan konfirmasi kesiapan kerja. Silakan hubungi kontak di bawah ini.
                    </p>
                </div>
                
                <div class="space-y-2 mt-4">
                    <p class="text-xs font-bold text-gray-400 uppercase mb-2">Kontak Kurator (WhatsApp)</p>
                    <a href="https://wa.me/6212345678" target="_blank" class="flex justify-between items-center p-3 border border-gray-200 rounded-lg hover:border-yellow-500 transition-colors group">
                        <span class="text-sm font-semibold text-gray-700 group-hover:text-yellow-600">Admin BPS #01</span>
                        <span class="text-xs text-gray-400">Hubungi &rarr;</span>
                    </a>
                    <a href="https://wa.me/6287654321" target="_blank" class="flex justify-between items-center p-3 border border-gray-200 rounded-lg hover:border-yellow-500 transition-colors group">
                        <span class="text-sm font-semibold text-gray-700 group-hover:text-yellow-600">Admin BPS #02</span>
                        <span class="text-xs text-gray-400">Hubungi &rarr;</span>
                    </a>
                </div>
            </div>

        </div>
    @endif
</div>
@endsection