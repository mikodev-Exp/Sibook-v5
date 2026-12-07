@extends('layouts.role', ['role' => 'mahasiswa'])

@section('title', 'Dashboard Mahasiswa')

@section('content')

@php
    $namaDepan = explode(' ', trim($user->name))[0];

    $jamServer = (int) now()->format('G');
    if ($jamServer >= 4 && $jamServer < 11) {
        $sapaan = 'Selamat pagi';
    } elseif ($jamServer < 15) {
        $sapaan = 'Selamat siang';
    } elseif ($jamServer < 18) {
        $sapaan = 'Selamat sore';
    } else {
        $sapaan = 'Selamat malam';
    }

    $hariIndo  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulanIndo = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tglIndo = fn ($tanggal) => $tanggal ? $tanggal->format('d') . ' ' . $bulanIndo[(int) $tanggal->format('n')] . ' ' . $tanggal->format('Y') : '-';

    $mulai     = $magang && $magang->tanggal_mulai ? \Carbon\Carbon::parse($magang->tanggal_mulai) : null;
    $selesai   = $magang && $magang->tanggal_selesai ? \Carbon\Carbon::parse($magang->tanggal_selesai) : null;
    $hariIni   = now();
    $totalHari = ($mulai && $selesai) ? (int) $mulai->diffInDays($selesai) + 1 : 0;

    $hariBerjalan = 0;
    if ($mulai && $hariIni->gte($mulai)) {
        $hariBerjalan = (int) $mulai->diffInDays($hariIni) + 1;
    }
    if ($selesai && $hariIni->gt($selesai)) {
        $hariBerjalan = $totalHari;
    }
    $hariBerjalan   = max(0, min($hariBerjalan, $totalHari));
    $sisaHari       = max(0, $totalHari - $hariBerjalan);
    $progressMagang = $totalHari > 0 ? (int) round($hariBerjalan / $totalHari * 100) : 0;

    if ($mulai && $hariIni->lt($mulai)) {
        $statusMagang = ['Belum Dimulai', 'theme-soft'];
    } elseif ($selesai && $hariIni->gt($selesai)) {
        $statusMagang = ['Periode Selesai', 'bg-slate-100 text-slate-700'];
    } else {
        $statusMagang = ['Sedang Berlangsung', 'bg-[#ECFDF5] text-[#059669]'];
    }

    $durasiKerja = null;
    if ($presensiHariIni && $presensiHariIni->jam_masuk && $presensiHariIni->jam_pulang) {
        $menit       = (int) abs(\Carbon\Carbon::parse($presensiHariIni->jam_pulang)->diffInMinutes(\Carbon\Carbon::parse($presensiHariIni->jam_masuk)));
        $durasiKerja = intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
    }

    $menuCepat = [
        [
            'judul' => 'Presensi Harian',
            'desk'  => 'Catat jam masuk dan pulang kerja',
            'href'  => route('mahasiswa.presensi.index'),
        ],
        [
            'judul' => 'Catatan Logbook',
            'desk'  => 'Laporkan aktivitas magang harian',
            'href'  => route('mahasiswa.logbook.index'),
        ],
        [
            'judul' => 'Permohonan Izin',
            'desk'  => 'Ajukan izin tidak masuk atau sakit',
            'href'  => route('mahasiswa.perizinan.index'),
        ],
        [
            'judul' => 'Profil Peserta',
            'desk'  => 'Kelola data diri dan akun Anda',
            'href'  => route('profile.edit'),
        ],
    ];
@endphp

<div class="space-y-6">

    {{-- Header Sambutan & Progres Magang --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold {{ $statusMagang[1] }}">
                    {{ $statusMagang[0] }}
                </span>

                <h1 class="mt-3 text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                    {{ $sapaan }}, {{ $namaDepan }}
                </h1>

                <p class="text-sm text-slate-600 mt-1.5 max-w-xl leading-relaxed">
                    Pantau kehadiran harian, progres masa magang, dan catatan logbook Anda di BPS Kota Surabaya.
                </p>

                <div class="flex flex-wrap items-center gap-2.5 mt-5 text-xs font-medium">
                    <span class="px-3 py-1.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-slate-700">
                        Hari {{ $hariBerjalan }} dari {{ $totalHari }}
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-slate-700">
                        Sisa {{ $sisaHari }} hari
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-[#ECFDF5] text-[#059669] font-semibold">
                        Progres {{ $progressMagang }}%
                    </span>
                </div>
            </div>

            <div class="bg-[#F8FAFC] border border-slate-200 p-5 rounded-2xl md:text-right min-w-[220px]">
                <p class="text-xs font-medium text-slate-500">Waktu Server (WIB)</p>
                <div id="liveClock" class="mt-1 text-2xl sm:text-3xl font-bold text-[#0F172A] tabular-nums">--:--:--</div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $hariIndo[(int) $hariIni->format('w')] }}, {{ $tglIndo($hariIni) }}
                </p>
            </div>
        </div>

        <div class="mt-6 pt-5 border-t border-slate-100">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500 mb-2">
                <span>Progres Periode Magang</span>
                <span class="theme-text font-semibold">{{ $progressMagang }}% selesai</span>
            </div>
            <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                <div class="theme-bg h-full rounded-full transition-all duration-700" style="width: {{ $progressMagang }}%"></div>
            </div>
        </div>
    </div>

    {{-- Profil Singkat & Kartu Presensi Hari Ini --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">

        {{-- Profil Singkat --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3.5 mb-5 pb-4 border-b border-slate-100">
                    <div class="w-11 h-11 rounded-xl theme-bg text-white font-bold text-sm flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-[#0F172A] truncate">{{ $user->name }}</h3>
                        <p class="text-xs font-medium text-[#059669]">Peserta Magang Aktif</p>
                    </div>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-2">
                        <dt class="text-slate-500">Email</dt>
                        <dd class="font-medium text-[#0F172A] text-right truncate max-w-[190px]">{{ $user->email }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <dt class="text-slate-500">Kampus</dt>
                        <dd class="font-medium text-[#0F172A] text-right truncate max-w-[190px]">{{ $user->mahasiswaProfile->universitas ?? '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <dt class="text-slate-500">Jurusan</dt>
                        <dd class="font-medium text-[#0F172A] text-right truncate max-w-[190px]">{{ $user->mahasiswaProfile->jurusan ?? ($user->mahasiswaProfile->program_studi ?? '-') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <dt class="text-slate-500">Tim Kerja</dt>
                        <dd class="font-medium text-[#0F172A] text-right">{{ $magang?->tim?->nama ?? 'Belum dialokasikan' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-2 pt-3 border-t border-slate-100">
                        <dt class="text-slate-500">Periode</dt>
                        <dd class="font-medium text-[#0F172A] text-right">
                            {{ $mulai ? $mulai->translatedFormat('d M') : '-' }} &ndash; {{ $selesai ? $selesai->translatedFormat('d M Y') : '-' }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100">
                <a href="{{ route('profile.edit') }}"
                   class="inline-flex items-center justify-center w-full py-2.5 px-4 rounded-xl bg-[#F8FAFC] theme-hover-soft border border-slate-200 text-sm font-medium text-[#0F172A] transition">
                    Kelola Profil
                </a>
            </div>
        </div>

        {{-- Presensi Masuk & Keluar Hari Ini --}}
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-5 sm:gap-6">
            {{-- Presensi Masuk --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-medium text-slate-500">Jadwal 07:30 WIB</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#F8FAFC] text-slate-600 border border-slate-200">Pagi</span>
                    </div>
                    <h3 class="text-lg font-semibold text-[#0F172A]">Presensi Masuk</h3>
                    <p class="text-sm text-slate-500 mt-1">Verifikasi lokasi kedatangan di BPS.</p>
                </div>

                <div class="mt-6">
                    @if($presensiHariIni && $presensiHariIni->jam_masuk)
                        <div class="p-4 bg-[#ECFDF5] border border-[#059669]/20 rounded-xl">
                            <p class="text-xs font-semibold text-[#059669]">Tercatat Masuk</p>
                            <p class="text-base font-bold text-[#0F172A] mt-1 tabular-nums">Pukul {{ substr($presensiHariIni->jam_masuk, 0, 5) }} WIB</p>
                        </div>
                    @else
                        <a href="{{ route('mahasiswa.presensi.index') }}"
                           class="w-full inline-flex items-center justify-center py-3 px-4 theme-btn-primary font-semibold text-sm rounded-xl">
                            Lakukan Presensi Masuk
                        </a>
                    @endif
                </div>
            </div>

            {{-- Presensi Keluar --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-medium text-slate-500">Jadwal 16:00 WIB</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#F8FAFC] text-slate-600 border border-slate-200">Sore</span>
                    </div>
                    <h3 class="text-lg font-semibold text-[#0F172A]">Presensi Keluar</h3>
                    <p class="text-sm text-slate-500 mt-1">Catat kepulangan saat jam kerja selesai.</p>
                </div>

                <div class="mt-6">
                    @if($presensiHariIni && $presensiHariIni->jam_pulang)
                        <div class="p-4 theme-soft border theme-border-soft rounded-xl">
                            <p class="text-xs font-semibold theme-text">Tercatat Keluar</p>
                            <p class="text-base font-bold text-[#0F172A] mt-1 tabular-nums">
                                Pukul {{ substr($presensiHariIni->jam_pulang, 0, 5) }} WIB
                            </p>
                            @if($durasiKerja)
                                <p class="text-xs text-slate-600 mt-1">Durasi: {{ $durasiKerja }}</p>
                            @endif
                        </div>
                    @elseif(!$presensiHariIni || !$presensiHariIni->jam_masuk)
                        <div class="p-4 bg-[#F8FAFC] border border-slate-200 rounded-xl text-center">
                            <p class="text-sm font-medium text-slate-500">Belum presensi masuk</p>
                        </div>
                    @elseif(!$logbookHariIni)
                        <a href="{{ route('mahasiswa.logbook.index') }}"
                           class="w-full inline-flex items-center justify-center py-3 px-4 theme-btn-primary font-semibold text-sm rounded-xl">
                            Isi Logbook Dulu
                        </a>
                    @else
                        <a href="{{ route('mahasiswa.presensi.index') }}"
                           class="w-full inline-flex items-center justify-center py-3 px-4 theme-btn-primary font-semibold text-sm rounded-xl">
                            Lakukan Presensi Keluar
                        </a>
                    @endif
                </div>
            </div>
        </div>

    </div>

    {{-- 4 Metrik Statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <span class="text-xs font-medium text-slate-500">Presensi Hadir</span>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-[#0F172A] tabular-nums">{{ $totalPresensi }}</span>
                <span class="text-xs text-slate-500">Hari</span>
            </div>
            <div class="w-full bg-slate-100 h-1.5 rounded-full mt-4 overflow-hidden">
                <div class="bg-[#059669] h-full rounded-full" style="width: {{ $totalHari > 0 ? min(100, round(($totalPresensi / $totalHari) * 100)) : 0 }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <span class="text-xs font-medium text-slate-500">Entri Logbook</span>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-[#0F172A] tabular-nums">{{ $totalLogbook }}</span>
                <span class="text-xs text-slate-500">Aktivitas</span>
            </div>
            <div class="w-full bg-slate-100 h-1.5 rounded-full mt-4 overflow-hidden">
                <div class="theme-bg h-full rounded-full" style="width: {{ min(100, $totalLogbook * 5) }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <span class="text-xs font-medium text-slate-500">Izin Disetujui</span>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-[#0F172A] tabular-nums">{{ $totalIzin }}</span>
                <span class="text-xs text-slate-500">Pengajuan</span>
            </div>
            <div class="w-full bg-slate-100 h-1.5 rounded-full mt-4 overflow-hidden">
                <div class="theme-bg h-full rounded-full" style="width: {{ min(100, $totalIzin * 20) }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-slate-500">Rata-rata Masuk</span>
                @if(($totalMenitTerlambat ?? 0) > 0)
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                        +{{ $totalMenitTerlambat }}m
                    </span>
                @endif
            </div>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl font-bold text-[#0F172A] tabular-nums">{{ $rataRataFormat }}</span>
                <span class="text-xs text-slate-500">WIB</span>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Terlambat:</span>
                <span class="font-semibold {{ ($totalMenitTerlambat ?? 0) > 0 ? 'text-[#0F172A]' : 'text-[#059669]' }}">
                    {{ ($totalMenitTerlambat ?? 0) > 0 ? ($totalMenitTerlambat . ' menit') : '0 menit' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Presentase Kehadiran, Kekurangan Jam Kerja & Pie Chart Kehadiran --}}
    @if(isset($kekuranganJamKerja) && isset($presensiPieData) && isset($persentaseKehadiran))
        @php
            $persenHadirVal = (float) ($persentaseKehadiran['persentase'] ?? 0);
            $hariKerjaEfektif = (int) ($persentaseKehadiran['hari_kerja'] ?? 0);
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
            {{-- Kolom Kiri: Card Presentase Kehadiran + Card Kekurangan Jam Kerja --}}
            <div class="space-y-5 sm:space-y-6">
                {{-- Card Presentase Kehadiran --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6">
                    <div class="pb-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-[#0F172A]">Presentase Kehadiran</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Tingkat kehadiran Anda terhadap hari kerja efektif berjalan.</p>
                    </div>

                    <div class="mt-5 flex items-baseline justify-between gap-3">
                        <div>
                            <span class="text-2xl sm:text-3xl font-bold text-[#0F172A] tabular-nums">
                                {{ $persenHadirVal }}%
                            </span>
                            <span class="text-xs text-slate-500 ml-1.5 tabular-nums">
                                ({{ $persentaseKehadiran['hari_hadir'] }} dari {{ $hariKerjaEfektif }} hari kerja)
                            </span>
                        </div>
                    </div>

                    <div class="w-full bg-slate-100 h-2.5 rounded-full mt-3.5 overflow-hidden">
                        <div class="bg-[#059669] h-full rounded-full transition-all duration-700" style="width: {{ min(100, $persenHadirVal) }}%"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 mt-4">
                        <div class="p-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-center">
                            <span class="text-[11px] text-slate-500 block">Hadir</span>
                            <span class="text-sm font-bold text-[#059669] tabular-nums">{{ $persentaseKehadiran['hari_hadir'] }} hari</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-center">
                            <span class="text-[11px] text-slate-500 block">Izin</span>
                            <span class="text-sm font-bold text-[#0F172A] tabular-nums">{{ $persentaseKehadiran['hari_izin'] }} hari</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-center">
                            <span class="text-[11px] text-slate-500 block">Alpa</span>
                            <span class="text-sm font-bold {{ ($persentaseKehadiran['hari_tidak_hadir'] ?? 0) > 0 ? 'text-rose-600' : 'text-[#0F172A]' }} tabular-nums">{{ $persentaseKehadiran['hari_tidak_hadir'] }} hari</span>
                        </div>
                    </div>
                </div>

                {{-- Kartu Jumlah Kekurangan Jam Kerja --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-semibold text-[#0F172A]">Jumlah Kekurangan Jam Kerja</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Akumulasi keterlambatan &amp; ketidakhadiran setelah kompensasi lembur.</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ ($kekuranganJamKerja['total_detik'] ?? 0) > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-[#ECFDF5] text-[#059669] border border-[#059669]/20' }}">
                            {{ ($kekuranganJamKerja['total_detik'] ?? 0) > 0 ? 'Ada Kekurangan' : 'Tertib' }}
                        </span>
                    </div>

                    <div class="mt-5 flex flex-wrap items-baseline justify-between gap-3">
                        <div>
                            <span class="text-xs font-medium text-slate-500 block">Total Kekurangan Saat Ini</span>
                            <div class="mt-1 text-2xl sm:text-3xl font-bold tabular-nums {{ ($kekuranganJamKerja['total_detik'] ?? 0) > 0 ? 'text-rose-600' : 'text-[#059669]' }}">
                                {{ $kekuranganJamKerja['label'] }}
                            </div>
                        </div>
                        @if(($kekuranganJamKerja['total_detik'] ?? 0) > 0)
                            <span class="text-xs font-semibold text-slate-600 px-3 py-1.5 rounded-xl bg-[#F8FAFC] border border-slate-200 tabular-nums">
                                {{ number_format($kekuranganJamKerja['total_jam_desimal'], 2) }} jam
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-5">
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200">
                            <span class="text-[11px] font-medium text-slate-500 block">Keterlambatan</span>
                            <span class="text-sm font-bold text-[#0F172A] mt-0.5 block tabular-nums">
                                {{ ($kekuranganJamKerja['terlambat_detik'] ?? 0) > 0 ? $kekuranganJamKerja['terlambat_label'] : '0 menit' }}
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200">
                            <span class="text-[11px] font-medium text-slate-500 block">Tanpa Keterangan</span>
                            <span class="text-sm font-bold text-[#0F172A] mt-0.5 block tabular-nums">
                                {{ $kekuranganJamKerja['hari_tidak_hadir'] ?? 0 }} hari
                            </span>
                            @if(($kekuranganJamKerja['hari_tidak_hadir'] ?? 0) > 0)
                                <span class="text-[11px] text-slate-500 block mt-0.5">({{ $kekuranganJamKerja['tidak_hadir_label'] }})</span>
                            @endif
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200">
                            <span class="text-[11px] font-medium text-slate-500 block">Kompensasi Lembur</span>
                            <span class="text-sm font-bold {{ ($kekuranganJamKerja['dikompensasi_detik'] ?? 0) > 0 ? 'text-[#059669]' : 'text-[#0F172A]' }} mt-0.5 block tabular-nums">
                                {{ ($kekuranganJamKerja['dikompensasi_detik'] ?? 0) > 0 ? '-' . $kekuranganJamKerja['kompensasi_label'] : '0 jam' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-500">1 hari tanpa keterangan setara 7,5 jam kerja.</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('mahasiswa.presensi.index') }}" class="font-semibold theme-text hover:underline">Riwayat Presensi &rarr;</a>
                        <a href="{{ route('mahasiswa.presensi-lembur.index') }}" class="font-semibold text-slate-700 hover:underline">Lembur &rarr;</a>
                    </div>
                </div>
            </div>
            </div>

            {{-- Kartu Pie Chart Kehadiran (Tepat Waktu vs Terlambat) --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-2 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-semibold text-[#0F172A]">Statistik Kehadiran</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Perbandingan riwayat presensi tepat waktu dan terlambat.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full theme-soft text-xs font-semibold shrink-0 tabular-nums">
                        {{ $presensiPieData['total'] }} Presensi
                    </span>
                </div>

                @if(($presensiPieData['total'] ?? 0) > 0)
                    <div class="my-auto py-4 grid grid-cols-1 sm:grid-cols-2 items-center gap-5">
                        <div class="relative h-52 w-full flex items-center justify-center">
                            <canvas id="presensiPieChart" aria-label="Pie chart presensi tepat waktu dan terlambat" role="img"></canvas>
                        </div>

                        <div class="space-y-3">
                            <div class="p-3.5 rounded-xl bg-[#ECFDF5] border border-[#059669]/20 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-3 h-3 rounded-full bg-[#059669] shrink-0"></span>
                                    <div>
                                        <span class="text-xs font-semibold text-[#0F172A] block">Tepat Waktu</span>
                                        <span class="text-[11px] text-slate-600 tabular-nums">{{ $presensiPieData['persen_tepat_waktu'] }}% dari total</span>
                                    </div>
                                </div>
                                <span class="text-lg font-bold text-[#059669] tabular-nums">{{ $presensiPieData['tepat_waktu'] }}</span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-3 h-3 rounded-full bg-[#E11D48] shrink-0"></span>
                                    <div>
                                        <span class="text-xs font-semibold text-[#0F172A] block">Terlambat</span>
                                        <span class="text-[11px] text-slate-600 tabular-nums">{{ $presensiPieData['persen_terlambat'] }}% dari total</span>
                                    </div>
                                </div>
                                <span class="text-lg font-bold text-rose-600 tabular-nums">{{ $presensiPieData['terlambat'] }}</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="h-52 my-auto flex flex-col items-center justify-center text-center p-6 bg-[#F8FAFC] rounded-xl border border-dashed border-slate-200 mt-4">
                        <p class="text-sm font-semibold text-[#0F172A]">Belum Ada Riwayat Presensi</p>
                        <p class="text-xs text-slate-500 mt-1 max-w-xs">Grafik perbandingan tepat waktu dan terlambat akan muncul setelah Anda melakukan presensi.</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Menu Akses Cepat --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6">
        <div class="mb-4 pb-3 border-b border-slate-100">
            <h2 class="text-base font-semibold text-[#0F172A]">Akses Cepat</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($menuCepat as $menu)
                <a href="{{ $menu['href'] }}"
                   class="p-4 rounded-xl border border-slate-200 theme-hover-soft transition block">
                    <p class="text-sm font-semibold text-[#0F172A]">{{ $menu['judul'] }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $menu['desk'] }}</p>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Capaian Fase GSBPM --}}
    @if(isset($gsbpmRekap))
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-semibold text-[#0F172A]">Capaian Fase GSBPM</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Jumlah jenis GSBPM yang sudah Anda jalani beserta total kegiatannya.</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full theme-soft text-xs font-semibold self-start sm:self-auto">
                    {{ $gsbpmRekap['total_macam'] }} / {{ $gsbpmRekap['total_opsi'] }} Macam GSBPM
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach($gsbpmRekap['counts'] as $gsbpmLabel => $qty)
                    <div class="p-3 rounded-xl border flex items-center justify-between gap-2 {{ $qty > 0 ? 'theme-soft theme-border-soft' : 'bg-[#F8FAFC] border-slate-200 text-slate-500' }}">
                        <span class="text-xs font-medium truncate {{ $qty > 0 ? 'text-[#0F172A]' : 'text-slate-500' }}">{{ $gsbpmLabel }}</span>
                        <span class="text-sm font-bold tabular-nums shrink-0 {{ $qty > 0 ? 'theme-text' : 'text-slate-400' }}">{{ $qty }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Logbook Terbaru --}}
    @if(isset($logbookTerbaru) && $logbookTerbaru->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h2 class="text-base font-semibold text-[#0F172A]">Catatan Logbook Terakhir</h2>
                <a href="{{ route('mahasiswa.logbook.index') }}" class="text-sm font-medium theme-text hover:opacity-80">
                    Lihat semua &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($logbookTerbaru as $lb)
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-[#0F172A]">{{ $lb->kegiatan }}</span>
                                @if($lb->tim)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs theme-soft font-medium">
                                        {{ $lb->tim }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-slate-500 mt-1 line-clamp-2">{{ $lb->deskripsi }}</p>
                        </div>
                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0">
                            <span class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($lb->tanggal)->isoFormat('D MMM Y') }}</span>
                            @if($lb->status === \App\Enums\StatusLogbook::Draft || $lb->status === 'draft')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">Draft</span>
                            @elseif($lb->status === \App\Enums\StatusLogbook::Approved || $lb->status === 'approved')
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#ECFDF5] text-[#059669]">Disetujui</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    function updateClock() {
        const el = document.getElementById('liveClock');
        if (!el) return;
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        el.textContent = `${h}:${m}:${s}`;
    }
    setInterval(updateClock, 1000);
    updateClock();

    document.addEventListener('DOMContentLoaded', () => {
        const pieCanvas = document.getElementById('presensiPieChart');
        if (!pieCanvas || typeof Chart === 'undefined') return;

        const pieStats = @json($presensiPieData ?? ['tepat_waktu' => 0, 'terlambat' => 0]);
        new Chart(pieCanvas.getContext('2d'), {
            type: 'pie',
            data: {
                labels: ['Tepat Waktu', 'Terlambat'],
                datasets: [{
                    data: [pieStats.tepat_waktu ?? 0, pieStats.terlambat ?? 0],
                    backgroundColor: ['#059669', '#E11D48'],
                    borderColor: '#FFFFFF',
                    borderWidth: 2,
                    hoverOffset: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleFont: { size: 12, family: 'Poppins' },
                        bodyFont: { size: 12, family: 'Poppins' },
                        padding: 10,
                        cornerRadius: 8,
                    }
                }
            }
        });
    });
</script>
@endsection
