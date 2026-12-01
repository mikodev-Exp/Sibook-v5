@extends('layouts.role', ['role' => 'mahasiswa'])

@section('title', 'Presensi Harian')

@section('content')

@php
    $masukSudah  = $presensiHariIni && $presensiHariIni->jam_masuk;
    $pulangSudah = $presensiHariIni && $presensiHariIni->jam_pulang;

    $durasiHariIni = null;
    if ($masukSudah && $pulangSudah) {
        $menit         = (int) abs(\Carbon\Carbon::parse($presensiHariIni->jam_pulang)->diffInMinutes(\Carbon\Carbon::parse($presensiHariIni->jam_masuk)));
        $durasiHariIni = intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
    }
@endphp

<!-- Alpine.js -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<style>
    [x-cloak] { display: none !important; }
</style>

<div x-data="presensiApp()" x-init="init()" class="max-w-5xl mx-auto space-y-8">

    {{-- HEADER PRESENSI HARIAN --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold
                    {{ today()->isWeekend() ? 'bg-slate-100 text-slate-700' : ($pulangSudah ? 'bg-[#ECFDF5] text-[#059669]' : 'theme-soft') }}">
                    @if(today()->isWeekend())
                        Akhir Pekan • Libur Presensi
                    @elseif($pulangSudah)
                        Presensi Hari Ini Selesai
                    @elseif($masukSudah)
                        Sudah Masuk • Jangan Lupa Presensi Keluar
                    @else
                        Menunggu Presensi Masuk
                    @endif
                </span>

                <h1 class="mt-3 text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                    Presensi Harian
                </h1>
                <p class="text-slate-600 mt-1.5 text-sm max-w-xl leading-relaxed">
                    Catat kehadiran harian Anda sesuai lokasi kantor BPS Kota Surabaya.
                </p>

                <div class="mt-5 flex flex-wrap gap-2.5 text-xs font-medium">
                    <span class="px-3.5 py-1.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-slate-700">
                        Batas Masuk: <strong class="text-[#0F172A]">07:30 WIB</strong>
                    </span>
                    <span class="px-3.5 py-1.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-slate-700">
                        Jam Pulang: <strong class="text-[#0F172A]">16:00 WIB</strong> (Jumat 16:30)
                    </span>
                </div>
            </div>

            <div class="lg:text-right bg-[#F8FAFC] border border-slate-200 p-5 rounded-2xl min-w-[220px]">
                <p class="text-xs font-medium text-slate-500">Waktu Sekarang (WIB)</p>
                <div class="mt-1 text-2xl lg:text-3xl font-bold text-[#0F172A] tabular-nums" x-text="jamSekarang">--:--:--</div>
                <div class="text-xs text-slate-500 mt-1" x-text="tanggalSekarang">-</div>
            </div>
        </div>
    </div>

    {{-- STATUS PERIODE MAGANG --}}
    @php
        $isMagangValid = false;
        $magangMessage = null;
        $magangBadgeType = 'warning';

        if (!isset($magang) || !$magang) {
            $magangMessage = 'Anda belum memiliki periode magang terdaftar. Silakan hubungi admin.';
            $magangBadgeType = 'error';
        } elseif (today()->lt($magang->tanggal_mulai)) {
            $magangMessage = 'Periode magang Anda dimulai pada ' . $magang->tanggal_mulai->translatedFormat('d F Y') . '. Presensi baru dapat dilakukan mulai tanggal tersebut.';
            $magangBadgeType = 'info';
        } elseif (today()->gt($magang->tanggal_selesai) || $magang->status !== \App\Enums\StatusMagang::Active) {
            $magangMessage = 'Periode magang Anda telah berakhir pada ' . $magang->tanggal_selesai->translatedFormat('d F Y') . '. Hubungi admin jika memerlukan perpanjangan.';
            $magangBadgeType = 'error';
        } else {
            $isMagangValid = true;
        }
    @endphp

    @if(!$isMagangValid)
        <div class="p-4 sm:p-5 rounded-2xl border text-sm bg-white border-slate-300 border-l-4 border-l-[#0F172A] text-[#0F172A]">
            <p class="font-semibold">{{ $magangBadgeType === 'error' ? 'Periode Magang Tidak Aktif' : 'Periode Magang Belum Dimulai' }}</p>
            <p class="mt-1 text-slate-600 leading-relaxed">{{ $magangMessage }}</p>
        </div>
    @endif

    {{-- STATUS GPS & LOKASI --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-[#0F172A]" x-text="gpsError ? 'Lokasi Tidak Terdeteksi' : (lat ? 'Lokasi Terdeteksi' : 'Mencari Lokasi GPS...')"></p>
            <p class="text-xs text-slate-500 truncate mt-0.5" x-text="gpsError ? gpsError : (lat ? `Koordinat: ${lat.toFixed(5)}, ${lng.toFixed(5)}` : 'Aktifkan izin lokasi pada browser atau HP Anda')"></p>
        </div>
        <button type="button" @click="getLocation()"
                class="self-start sm:self-auto px-4 py-2 text-xs font-semibold rounded-xl theme-soft hover:opacity-90 transition">
            Perbarui Lokasi
        </button>
    </div>

    {{-- GRID AKSI PRESENSI --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- 1. Presensi Masuk --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500">Jadwal Pagi</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-[#F8FAFC] text-slate-600 border border-slate-200">
                        Maks 07:30
                    </span>
                </div>
                <h2 class="text-lg font-bold text-[#0F172A]">Presensi Masuk</h2>
                <p class="text-sm text-slate-500 mt-1">Konfirmasi kehadiran saat tiba di kantor.</p>
            </div>

            <div class="mt-6">
                @if($masukSudah)
                    <div class="bg-[#ECFDF5] border border-[#059669]/20 text-[#059669] p-4 rounded-xl text-center">
                        <p class="text-xs font-semibold">Tercatat Masuk</p>
                        <p class="text-base font-bold text-[#0F172A] mt-1 tabular-nums">Pukul {{ substr($presensiHariIni->jam_masuk, 0, 5) }} WIB</p>
                    </div>
                @else
                    @if(today()->isWeekend())
                        <div class="p-4 rounded-xl bg-[#F8FAFC] border border-slate-200 text-center">
                            <p class="text-sm font-semibold text-[#0F172A]">Akhir Pekan</p>
                            <p class="text-xs text-slate-500 mt-1">Presensi libur pada hari Sabtu &amp; Minggu.</p>
                        </div>
                    @elseif(!$isMagangValid)
                        <div class="p-4 rounded-xl bg-slate-100 border border-slate-200 text-center">
                            <p class="text-sm font-semibold text-slate-700">Presensi Nonaktif</p>
                            <p class="text-xs text-slate-500 mt-1">Periode magang belum aktif atau berakhir.</p>
                        </div>
                    @else
                        <form action="{{ route('mahasiswa.presensi.masuk') }}" method="POST" @submit.prevent="submitForm($event)">
                            @csrf
                            <input type="hidden" name="lat" x-model="lat">
                            <input type="hidden" name="lng" x-model="lng">
                            <button type="submit" :disabled="isLoading || !lat"
                                    class="w-full py-3 px-4 theme-btn-primary font-semibold text-sm rounded-xl disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-show="!isLoading">Absen Masuk Sekarang</span>
                                <span x-show="isLoading" x-cloak>Memproses...</span>
                            </button>
                            <p class="text-xs text-slate-500 mt-2 text-center" x-show="!lat && !gpsError" x-cloak>Menunggu koordinat lokasi...</p>
                            <p class="text-xs text-slate-700 mt-2 text-center" x-show="gpsError" x-cloak>Klik "Perbarui Lokasi" di atas.</p>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        {{-- 2. Presensi Keluar --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500">Jadwal Sore</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-[#F8FAFC] text-slate-600 border border-slate-200">
                        Min 16:00
                    </span>
                </div>
                <h2 class="text-lg font-bold text-[#0F172A]">Presensi Keluar</h2>
                <p class="text-sm text-slate-500 mt-1">Catat kepulangan saat jam kerja selesai.</p>
            </div>

            <div class="mt-6">
                @if($pulangSudah)
                    <div class="theme-soft border theme-border-soft p-4 rounded-xl text-center">
                        <p class="text-xs font-semibold theme-text">Tercatat Keluar</p>
                        <p class="text-base font-bold text-[#0F172A] mt-1 tabular-nums">Pukul {{ substr($presensiHariIni->jam_pulang, 0, 5) }} WIB</p>
                        @if($durasiHariIni)
                            <p class="text-xs text-slate-600 mt-1">Durasi: {{ $durasiHariIni }}</p>
                        @endif
                    </div>
                @elseif(!$masukSudah)
                    <div class="bg-[#F8FAFC] border border-slate-200 text-slate-600 p-4 rounded-xl text-center text-sm">
                        <p class="font-medium">Belum Presensi Masuk</p>
                        <p class="text-xs text-slate-500 mt-1">Lakukan presensi masuk terlebih dahulu.</p>
                    </div>
                @else
                    <form action="{{ route('mahasiswa.presensi.keluar') }}" method="POST" @submit.prevent="submitForm($event)">
                        @csrf
                        <input type="hidden" name="lat" x-model="lat">
                        <input type="hidden" name="lng" x-model="lng">
                        <button type="submit" :disabled="isLoading || !lat"
                                class="w-full py-3 px-4 theme-btn-primary font-semibold text-sm rounded-xl disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-show="!isLoading">Absen Keluar Sekarang</span>
                            <span x-show="isLoading" x-cloak>Memproses...</span>
                        </button>
                        <p class="text-xs text-slate-500 mt-2 text-center">Pastikan logbook hari ini sudah diisi.</p>
                    </form>
                @endif
            </div>
        </div>

        {{-- 3. Presensi Luar Kantor --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-medium text-slate-500">Tugas Luar</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-[#F8FAFC] text-slate-600 border border-slate-200">
                        Kamera
                    </span>
                </div>
                <h2 class="text-lg font-bold text-[#0F172A]">Presensi Luar Kantor</h2>
                <p class="text-sm text-slate-500 mt-1 leading-relaxed">
                    Khusus tugas survei lapangan atau kegiatan luar kantor dengan foto bukti.
                </p>
            </div>

            <div class="mt-6">
                @if(today()->isWeekend())
                    <button type="button" disabled
                            class="w-full py-3 px-4 bg-slate-100 text-slate-400 font-semibold text-sm rounded-xl cursor-not-allowed border border-slate-200">
                        Libur Akhir Pekan
                    </button>
                @else
                    <button type="button" @click="openCamera()"
                            class="w-full py-3 px-4 bg-white hover:bg-[#F8FAFC] text-[#0F172A] border border-slate-300 font-semibold text-sm rounded-xl transition">
                        Buka Kamera Presensi
                    </button>
                @endif
            </div>
        </div>

    </div>

    {{-- RIWAYAT PRESENSI --}}
    <div id="riwayat-presensi-container"
         data-async-container
         @click="SiBookAsync.handleClick($event, 'riwayat-presensi-container')"
         class="bg-white rounded-2xl border border-slate-200 overflow-hidden">

        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row justify-between sm:items-center gap-4">
            <div>
                <h2 class="text-lg font-bold text-[#0F172A]">Riwayat Presensi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Daftar kehadiran harian Anda.</p>
            </div>

            <form method="GET" action="{{ url()->current() }}"
                  @submit.prevent="SiBookAsync.handleFormSubmit($event, 'riwayat-presensi-container')"
                  class="flex flex-wrap items-center gap-2 text-sm">
                <div class="flex items-center gap-1.5 bg-[#F8FAFC] border border-slate-200 px-3 py-1.5 rounded-xl">
                    <span class="text-xs text-slate-500 font-medium">Rentang:</span>
                    <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}"
                           @change="SiBookAsync.handleFormSubmit($event, 'riwayat-presensi-container')"
                           title="Tanggal Mulai"
                           class="text-xs border-0 bg-transparent p-0 text-[#0F172A] focus:ring-0">
                    <span class="text-slate-400 text-xs">s/d</span>
                    <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}"
                           @change="SiBookAsync.handleFormSubmit($event, 'riwayat-presensi-container')"
                           title="Tanggal Selesai"
                           class="text-xs border-0 bg-transparent p-0 text-[#0F172A] focus:ring-0">
                </div>
                <input type="month" name="bulan" value="{{ request('bulan') }}"
                       @change="SiBookAsync.handleFormSubmit($event, 'riwayat-presensi-container')"
                       title="Filter per Bulan"
                       class="text-xs border border-slate-200 rounded-xl px-3 py-2 cursor-pointer text-[#0F172A]">
                @if(request('bulan') || request('tanggal_dari') || request('tanggal_sampai'))
                    <a href="{{ url()->current() }}" class="text-xs theme-text hover:underline font-semibold ml-1">Reset</a>
                @endif
            </form>
        </div>

        {{-- Rekapitulasi Keterlambatan --}}
        <div class="p-5 sm:p-6 bg-[#F8FAFC] border-b border-slate-100">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-[#0F172A]">Rekapitulasi Keterlambatan</span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold {{ ($totalMenitTerlambat ?? 0) > 0 ? 'bg-slate-200 text-[#0F172A]' : 'bg-[#ECFDF5] text-[#059669]' }}">
                            {{ ($totalMenitTerlambat ?? 0) > 0 ? 'Ada Keterlambatan' : 'Tertib' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Batas jam masuk pukul <strong class="text-[#0F172A]">07:30 WIB</strong>. Total menit keterlambatan dicatat sejak awal magang.
                    </p>
                </div>

                <div class="flex items-center gap-6 md:border-l md:border-zinc-200 md:pl-6">
                    <div>
                        <span class="text-[10px] text-zinc-400 uppercase tracking-widest block">TOTAL KETERLAMBATAN</span>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl font-extrabold {{ ($totalMenitTerlambat ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $totalMenitTerlambat ?? 0 }}
                            </span>
                            <span class="text-xs font-semibold text-zinc-600">Menit</span>
                        </div>
                        @if(($totalMenitTerlambat ?? 0) >= 60)
                            <span class="text-[10px] text-zinc-400 block mt-0.5">
                                ({{ intdiv($totalMenitTerlambat, 60) }} jam {{ $totalMenitTerlambat % 60 }} menit)
                            </span>
                        @endif
                    </div>
                    <div class="border-l border-zinc-200 pl-4">
                        <span class="text-[10px] text-zinc-400 uppercase tracking-widest block">HARI TERLAMBAT</span>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl font-extrabold text-zinc-900">
                                {{ $totalHariTerlambat ?? 0 }}
                            </span>
                            <span class="text-xs font-semibold text-zinc-600">Hari</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs font-mono-tag">
                <thead>
                    <tr class="border-b border-zinc-100 text-zinc-400 uppercase tracking-wider bg-zinc-50/50">
                        <th class="py-3.5 px-6">Tanggal</th>
                        <th class="py-3.5 px-4">Jam Masuk</th>
                        <th class="py-3.5 px-4">Jam Pulang</th>
                        <th class="py-3.5 px-4">Durasi</th>
                        <th class="py-3.5 px-6 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 text-zinc-800">
                    @forelse($riwayat as $row)
                        @php
                            $durasiBaris = null;
                            if ($row->jam_masuk && $row->jam_pulang) {
                                $menitBaris = (int) abs(\Carbon\Carbon::parse($row->jam_pulang)->diffInMinutes(\Carbon\Carbon::parse($row->jam_masuk)));
                                $durasiBaris = intdiv($menitBaris, 60) . 'j ' . ($menitBaris % 60) . 'm';
                            }
                        @endphp
                        <tr class="hover:bg-zinc-50/60 transition">
                            <td class="py-4 px-6 font-bold text-zinc-950">
                                {{ \Carbon\Carbon::parse($row->tanggal)->isoFormat('D MMM Y') }}
                            </td>
                            <td class="py-4 px-4 text-zinc-700">
                                @if($row->jam_masuk)
                                    <span class="font-medium text-zinc-900">{{ substr($row->jam_masuk, 0, 5) }}</span>
                                    @if($row->menit_terlambat > 0)
                                        <span class="block text-[10px] font-semibold text-rose-600 mt-0.5">
                                            +{{ $row->menit_terlambat }} mnt terlambat
                                        </span>
                                    @endif
                                @else
                                    <span class="text-zinc-300">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-zinc-700">
                                @if($row->jam_pulang)
                                    <span class="font-medium text-zinc-900">{{ substr($row->jam_pulang, 0, 5) }}</span>
                                @else
                                    <span class="text-zinc-300">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-zinc-500">
                                {{ $durasiBaris ?? '-' }}
                            </td>
                            <td class="py-4 px-6 text-right whitespace-nowrap">
                                @if($row->status_verifikasi === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        PENDING
                                    </span>
                                @else
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($row->status == 'terlambat' || $row->menit_terlambat > 0)
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                TERLAMBAT ({{ $row->menit_terlambat }} MNT)
                                            </span>
                                        @elseif($row->status == 'izin')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">IZIN</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">TEPAT WAKTU</span>
                                        @endif

                                        @if($row->keterangan == 'Pulang Terlalu Cepat')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">PULANG CEPAT</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-14 text-center">
                                <div class="flex flex-col items-center justify-center text-zinc-400 font-mono-tag">
                                    <p class="text-xs font-bold text-zinc-600">// BELUM ADA RIWAYAT PRESENSI</p>
                                    <p class="text-[11px] text-zinc-400 mt-1">Riwayat tercatat otomatis setelah presensi dilakukan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5 border-t border-zinc-100 bg-zinc-50/50">
            {{ $riwayat->withQueryString()->links() }}
        </div>
    </div>

    {{-- MODAL KAMERA --}}
    <div x-show="cameraOpen" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/70 backdrop-blur-sm p-4"
         @keydown.escape.window="closeCamera()">

        <div class="relative bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-zinc-200"
             @click.outside="closeCamera()">

            <div class="p-5 border-b border-zinc-100 flex justify-between items-center bg-zinc-50/60 font-mono-tag">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl bg-zinc-950 text-white flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-xs text-zinc-900">// KAMERA PRESENSI OFFSITE</h3>
                </div>
                <button type="button" @click="closeCamera()" class="text-zinc-400 hover:text-zinc-950 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-6">
                {{-- Video Stream --}}
                <div class="relative bg-zinc-950 rounded-2xl overflow-hidden aspect-video mb-4" x-show="!fotoCaptured">
                    <video x-ref="video" autoplay playsinline class="w-full h-full object-cover"></video>
                    <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-black/70 text-white text-[10px] font-mono-tag backdrop-blur-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> LIVE CAM
                    </span>
                    <p class="absolute bottom-3 inset-x-0 text-center text-rose-300 text-xs px-3 font-mono-tag" x-show="cameraError" x-text="cameraError"></p>
                </div>

                {{-- Preview Foto --}}
                <div class="relative bg-zinc-950 rounded-2xl overflow-hidden aspect-video mb-4" x-show="fotoCaptured" x-cloak>
                    <img :src="fotoData" class="w-full h-full object-cover">
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-mono-tag font-bold">
                        CAPTURED
                    </span>
                </div>

                <form action="{{ route('mahasiswa.presensi.kamera') }}" method="POST" @submit.prevent="submitKamera($event)">
                    @csrf
                    <input type="hidden" name="foto" x-model="fotoData">

                    <div class="mb-4" x-show="!fotoCaptured">
                        <button type="button" @click="ambilFoto()"
                                class="w-full py-3 bg-zinc-950 hover:bg-zinc-800 text-white font-mono-tag font-semibold text-xs rounded-xl transition shadow-sm">
                            AMBIL FOTO SEKARANG
                        </button>
                    </div>

                    <div x-show="fotoCaptured" x-cloak class="space-y-4">
                        <div>
                            <label class="block text-xs font-mono-tag uppercase text-zinc-600 mb-1.5">Alasan di Luar Kantor</label>
                            <textarea name="alasan" rows="2" required
                                      class="w-full border border-zinc-200 rounded-xl p-3 text-xs text-zinc-900 placeholder-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-950"
                                      placeholder="Contoh: Tugas dinas luar atau survei lapangan..."></textarea>
                        </div>

                        <div class="flex gap-3">
                            <button type="button" @click="retakeFoto()"
                                    class="w-1/3 py-2.5 bg-zinc-100 text-zinc-700 font-mono-tag font-semibold text-xs rounded-xl hover:bg-zinc-200 transition">
                                ULANGI
                            </button>
                            <button type="submit" :disabled="isLoading"
                                    class="w-2/3 py-2.5 bg-zinc-950 hover:bg-zinc-800 text-white font-mono-tag font-semibold text-xs rounded-xl transition shadow-sm disabled:opacity-50">
                                <span x-show="!isLoading">KIRIM PRESENSI</span>
                                <span x-show="isLoading" x-cloak>MENGIRIM...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function presensiApp() {
        return {
            jamSekarang: '',
            tanggalSekarang: '',
            lat: null,
            lng: null,
            gpsError: null,
            isLoading: false,
            cameraOpen: false,
            cameraError: null,
            fotoCaptured: false,
            fotoData: null,
            stream: null,

            init() {
                const updateClock = () => {
                    const now = new Date();
                    this.jamSekarang = now.toLocaleTimeString('id-ID', { hour12: false });
                    this.tanggalSekarang = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                };
                updateClock();
                setInterval(updateClock, 1000);

                this.getLocation();
            },

            getLocation() {
                this.gpsError = null;
                this.lat = null;
                this.lng = null;

                if (!navigator.geolocation) {
                    this.gpsError = 'Browser Anda tidak mendukung Geolocation.';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.lat = position.coords.latitude;
                        this.lng = position.coords.longitude;
                    },
                    (error) => {
                        this.gpsError = 'Gagal mendapatkan lokasi. Pastikan izin lokasi aktif.';
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            },

            submitForm(event) {
                if (this.isLoading) { event.preventDefault(); return; }
                this.isLoading = true;
                event.target.submit();
            },

            async openCamera() {
                this.cameraOpen = true;
                this.fotoCaptured = false;
                this.fotoData = null;
                this.cameraError = null;

                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                }

                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    this.$refs.video.srcObject = this.stream;
                } catch (err) {
                    this.cameraError = 'Tidak dapat mengakses kamera: ' + err.message;
                }
            },

            closeCamera() {
                this.cameraOpen = false;
                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                }
            },

            ambilFoto() {
                const video = this.$refs.video;
                const canvas = document.createElement('canvas');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);

                this.fotoData = canvas.toDataURL('image/jpeg', 0.8);
                this.fotoCaptured = true;

                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                }
            },

            retakeFoto() {
                this.fotoCaptured = false;
                this.fotoData = null;
                this.openCamera();
            },

            submitKamera(event) {
                if (!this.fotoCaptured) { event.preventDefault(); return; }
                if (this.isLoading) { event.preventDefault(); return; }
                this.isLoading = true;
                event.target.submit();
            }
        }
    }
</script>

@endsection
