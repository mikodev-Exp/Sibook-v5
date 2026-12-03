@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Dashboard Super User')

@section('content')
<div class="space-y-6">

    {{-- Header Ringkas --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Panel Super User</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">Pusat Kendali Sistem</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl leading-relaxed">
                Ringkasan operasional harian, finalisasi permohonan magang, kehadiran peserta, dan aktivitas logbook BPS Kota Surabaya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-[#F8FAFC] px-4 py-2.5 rounded-xl border border-slate-200 text-left sm:text-right">
                <div class="text-base font-bold text-[#0F172A] tabular-nums" id="clock">00:00:00 WIB</div>
                <div class="text-xs text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</div>
            </div>
            <a href="{{ route('superuser.permohonan.index') }}"
               class="inline-flex items-center gap-2.5 px-5 py-3 rounded-xl theme-btn-primary text-sm font-semibold">
                <span>Finalisasi Magang</span>
                @if($pengajuanMasuk > 0)
                    <span class="px-2 py-0.5 rounded-full bg-white theme-text text-xs font-bold">{{ $pengajuanMasuk }}</span>
                @endif
            </a>
        </div>
    </div>

    {{-- 4 Kartu Ringkasan KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        {{-- 1. Menunggu Finalisasi --}}
        <div class="theme-bg text-white p-6 rounded-2xl flex flex-col justify-between transition-colors">
            <div>
                <p class="text-sm font-medium text-white/85">Menunggu Finalisasi</p>
                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight mt-2 tabular-nums">{{ $pengajuanMasuk }}</h2>
            </div>
            <div class="mt-5 pt-3.5 border-t border-white/20 flex items-center justify-between text-xs">
                <span class="text-white/80">Berkas permohonan</span>
                <span class="font-semibold">{{ $pengajuanMasuk > 0 ? 'Perlu tindakan' : 'Selesai' }}</span>
            </div>
        </div>

        {{-- 2. Mahasiswa Aktif --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Mahasiswa Aktif</p>
                <h2 class="text-3xl sm:text-4xl font-bold text-[#0F172A] tracking-tight mt-2 tabular-nums">{{ $totalMahasiswa }}</h2>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Peserta magang</span>
                <span class="font-semibold text-[#059669]">Aktif</span>
            </div>
        </div>

        {{-- 3. Total Admin --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Total Admin</p>
                <h2 class="text-3xl sm:text-4xl font-bold text-[#0F172A] tracking-tight mt-2 tabular-nums">{{ $totalAdmin }}</h2>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Pengelola sistem</span>
                <span class="font-semibold text-slate-700">Terdaftar</span>
            </div>
        </div>

        {{-- 4. Logbook Pending --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Logbook Pending</p>
                <h2 class="text-3xl sm:text-4xl font-bold text-[#0F172A] tracking-tight mt-2 tabular-nums">{{ $logbookPending }}</h2>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Status draft</span>
                <span class="font-semibold {{ $logbookPending > 0 ? 'text-[#0284C7]' : 'text-[#059669]' }}">
                    {{ $logbookPending > 0 ? 'Butuh review' : 'Semua selesai' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Grafik --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
        <div class="lg:col-span-2 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-[#0F172A]">Tren Kehadiran Mahasiswa (7 Hari Terakhir)</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Perbandingan hadir tepat waktu, terlambat, dan izin.</p>
                </div>
                <div class="flex flex-wrap gap-4 text-xs font-medium text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-[#059669] rounded-full"></span> Hadir</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-[#0284C7] rounded-full"></span> Terlambat</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-slate-400 rounded-full"></span> Izin</span>
                </div>
            </div>
            <div class="h-64 w-full">
                <canvas id="chartTren"></canvas>
            </div>
        </div>

        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 flex flex-col justify-between">
            <div class="mb-4 pb-4 border-b border-slate-100">
                <h3 class="text-base font-semibold text-[#0F172A]">Distribusi Divisi / Tim</h3>
                <p class="text-sm text-slate-500 mt-0.5">Aktivitas penugasan per unit tim.</p>
            </div>
            <div class="h-60 w-full flex items-center justify-center">
                <canvas id="chartDivisi"></canvas>
            </div>
        </div>
    </div>

    {{-- Daftar Bawah: Presensi Masuk & Asal Perguruan Tinggi --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-[#0F172A]">Presensi Masuk Terkini</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Aktivitas kehadiran mahasiswa hari ini.</p>
                </div>
                <a href="{{ route('superuser.presensi.index') }}" class="text-sm font-medium text-[#0284C7] hover:text-[#0369A1]">
                    Lihat semua
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recentPresensi as $presensi)
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#0F172A] truncate">{{ $presensi->user->name ?? 'Unknown' }}</p>
                            <p class="text-xs text-slate-500 truncate mt-0.5">
                                {{ $presensi->user->mahasiswaProfile->universitas ?? '-' }} • {{ $presensi->tipe_presensi === 'kantor' ? 'WFO Kantor' : 'Dinas Luar' }}
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-semibold text-[#0F172A] tabular-nums">{{ substr($presensi->jam_masuk ?? '--:--', 0, 5) }} WIB</p>
                            <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $presensi->status === \App\Enums\StatusPresensi::Hadir ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-[#F0F9FF] text-[#0284C7]' }}">
                                {{ $presensi->status->label() }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 text-center py-8">Belum ada data presensi hari ini.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-[#0F172A]">Perguruan Tinggi Asal</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Sebaran institusi mahasiswa magang.</p>
                </div>
                <span class="px-3 py-1 bg-[#F8FAFC] text-slate-700 text-xs font-semibold rounded-lg border border-slate-200">
                    {{ $totalMhsProfile }} Mahasiswa
                </span>
            </div>

            <div class="space-y-4">
                @forelse($universitasData as $univ)
                    @php
                        $persen = $totalMhsProfile > 0 ? round(($univ->total / $totalMhsProfile) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex justify-between text-sm text-slate-700 mb-1.5 gap-2">
                            <span class="font-medium truncate">{{ $univ->universitas }}</span>
                            <span class="text-slate-500 shrink-0 tabular-nums">{{ $univ->total }} ({{ $persen }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                            <div class="h-2 rounded-full {{ $loop->first ? 'bg-[#0284C7]' : ($loop->iteration == 2 ? 'bg-[#059669]' : 'bg-slate-400') }}"
                                 style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 text-center py-8">Belum ada data universitas.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Rekap Capaian Fase GSBPM per Mahasiswa --}}
    <x-gsbpm-rekap-card :items="$gsbpmMahasiswa ?? collect()" />
</div>

<script>
    function updateSuperUserClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const el = document.getElementById('clock');
        if (el) el.textContent = `${hours}:${minutes}:${seconds} WIB`;
    }
    updateSuperUserClock();
    setInterval(updateSuperUserClock, 1000);
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const elTren = document.getElementById('chartTren');
        if (elTren) {
            new Chart(elTren.getContext('2d'), {
                type: 'line',
                data: {
                    labels: {!! json_encode($chartDates) !!},
                    datasets: [
                        {
                            label: 'Hadir',
                            data: {!! json_encode($chartHadir) !!},
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.08)',
                            tension: 0.35,
                            fill: true,
                            borderWidth: 2,
                            pointRadius: 3,
                        },
                        {
                            label: 'Terlambat',
                            data: {!! json_encode($chartTerlambat) !!},
                            borderColor: '#0284C7',
                            backgroundColor: 'rgba(2, 132, 199, 0.08)',
                            tension: 0.35,
                            fill: true,
                            borderWidth: 2,
                            pointRadius: 3,
                        },
                        {
                            label: 'Izin/Sakit',
                            data: {!! json_encode($chartIzin) !!},
                            borderColor: '#64748B',
                            backgroundColor: 'rgba(100, 116, 139, 0.08)',
                            tension: 0.35,
                            fill: true,
                            borderWidth: 2,
                            pointRadius: 3,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: '#0F172A',
                            titleFont: { family: 'Poppins', size: 12 },
                            bodyFont: { family: 'Poppins', size: 12 },
                            padding: 10,
                            cornerRadius: 8,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, color: '#64748B', font: { family: 'Poppins', size: 11 } },
                            grid: { color: '#F1F5F9' }
                        },
                        x: {
                            ticks: { color: '#64748B', font: { family: 'Poppins', size: 11 } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        const elDivisi = document.getElementById('chartDivisi');
        if (elDivisi) {
            const bgColors = ['#0284C7', '#059669', '#0F172A', '#64748B', '#38BDF8', '#94A3B8'];
            new Chart(elDivisi.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: {!! json_encode($timLabels) !!},
                    datasets: [{
                        data: {!! json_encode($timData) !!},
                        backgroundColor: bgColors,
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 8,
                                color: '#475569',
                                font: { family: 'Poppins', size: 12 }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection
