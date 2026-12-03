@extends('layouts.role', ['role' => 'admin'])

@section('title', 'Dashboard Admin')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6">

    {{-- Header Sambutan & Jam Server --}}
    <div x-data="liveClock()" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Panel Admin</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                <span x-text="greeting">Selamat Bekerja</span>, {{ auth()->user()->name }}
            </h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl leading-relaxed">
                Ringkasan harian kehadiran peserta magang, verifikasi logbook, dan antrean permohonan BPS Kota Surabaya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-[#F8FAFC] border border-slate-200 px-4 py-2.5 rounded-xl">
                <div class="text-base font-bold text-[#0F172A] tabular-nums" x-text="timeString">--:--:-- WIB</div>
                <div class="text-xs text-slate-500" x-text="dateString">Memuat tanggal...</div>
            </div>

            <a href="{{ route('admin.logbook.index') }}"
               class="inline-flex items-center gap-2.5 px-5 py-3 theme-btn-primary rounded-xl text-sm font-semibold">
                <span>Review Logbook</span>
                @if($logbookPending > 0)
                    <span class="px-2 py-0.5 bg-white theme-text rounded-full text-xs font-bold">{{ $logbookPending }}</span>
                @endif
            </a>
        </div>
    </div>

    {{-- 4 Kartu Ringkasan KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        {{-- Card 1: Mahasiswa Aktif --}}
        <div x-data="animatedCounter({{ $totalMahasiswa }})" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Mahasiswa Aktif</p>
                <div class="mt-2 flex items-baseline gap-2.5">
                    <span class="text-3xl font-bold text-[#0F172A] tabular-nums" x-text="current">0</span>
                    <span class="text-xs font-semibold text-[#059669] bg-[#ECFDF5] px-2.5 py-0.5 rounded-full">Aktif</span>
                </div>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Pendaftar: {{ $totalPendaftar }}</span>
                <a href="{{ route('admin.mahasiswa.index') }}" class="font-semibold text-[#0284C7] hover:text-[#0369A1]">
                    Lihat data &rarr;
                </a>
            </div>
        </div>

        {{-- Card 2: Presensi Hari Ini --}}
        <div x-data="animatedCounter({{ $presensiHariIniCount }})" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Presensi Hari Ini</p>
                <div class="mt-2 flex items-baseline gap-2.5">
                    <span class="text-3xl font-bold text-[#0F172A] tabular-nums" x-text="current">0</span>
                    <span class="text-xs font-semibold text-[#0284C7] bg-[#F0F9FF] px-2.5 py-0.5 rounded-full">
                        {{ $tingkatKehadiranHariIni }}% Hadir
                    </span>
                </div>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">{{ $presensiHadirHariIni }} Tepat • {{ $presensiTerlambatHariIni }} Telat</span>
                <a href="{{ route('admin.presensi.index') }}" class="font-semibold text-[#0284C7] hover:text-[#0369A1]">
                    Monitoring &rarr;
                </a>
            </div>
        </div>

        {{-- Card 3: Logbook Pending --}}
        <div x-data="animatedCounter({{ $logbookPending }})" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Logbook Pending</p>
                <div class="mt-2 flex items-baseline gap-2.5">
                    <span class="text-3xl font-bold text-[#0F172A] tabular-nums" x-text="current">0</span>
                    @if($logbookPending > 0)
                        <span class="text-xs font-semibold text-[#0284C7] bg-[#F0F9FF] px-2.5 py-0.5 rounded-full">Perlu ditinjau</span>
                    @else
                        <span class="text-xs font-semibold text-[#059669] bg-[#ECFDF5] px-2.5 py-0.5 rounded-full">Semua selesai</span>
                    @endif
                </div>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Verifikasi harian</span>
                <a href="{{ route('admin.logbook.index', ['status' => 'submitted']) }}" class="font-semibold text-[#0284C7] hover:text-[#0369A1]">
                    Review &rarr;
                </a>
            </div>
        </div>

        {{-- Card 4: Pengajuan Masuk --}}
        <div x-data="animatedCounter({{ $permohonanPending + $perizinanPending }})" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Pengajuan Masuk</p>
                <div class="mt-2 flex items-baseline gap-2.5">
                    <span class="text-3xl font-bold text-[#0F172A] tabular-nums" x-text="current">0</span>
                    <span class="text-xs font-semibold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-full">Berkas &amp; Izin</span>
                </div>
            </div>
            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">{{ $permohonanPending }} Magang • {{ $perizinanPending }} Izin</span>
                <a href="{{ route('admin.permohonan.index') }}" class="font-semibold text-[#0284C7] hover:text-[#0369A1]">
                    Buka berkas &rarr;
                </a>
            </div>
        </div>
    </div>

    {{-- Grafik Interaktif --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
        @php
            $hasTrendData = (array_sum($trendHadir) + array_sum($trendTerlambat) + array_sum($trendIzin)) > 0;
            $hasTimData = !empty($timDistribution) && array_sum($timDistribution) > 0;
        @endphp

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-[#0F172A]">Tren Kehadiran Mahasiswa Magang</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Statistik hadir tepat waktu, terlambat, dan izin.</p>
                </div>
                @if($hasTrendData)
                    <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-600">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#059669]"></span> Hadir</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span> Terlambat</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> Izin</span>
                    </div>
                @endif
            </div>

            @if($hasTrendData)
                <div class="relative h-72 w-full">
                    <canvas id="kehadiranChart"></canvas>
                </div>
            @else
                <div class="h-64 flex flex-col items-center justify-center text-center p-6 bg-[#F8FAFC] rounded-xl border border-dashed border-slate-200">
                    <p class="text-sm font-semibold text-[#0F172A]">Belum Ada Riwayat Presensi</p>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm">Grafik tren kehadiran tampil otomatis saat mahasiswa mencatatkan presensi.</p>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div class="mb-4 pb-4 border-b border-slate-100">
                <h3 class="text-base font-semibold text-[#0F172A]">Distribusi Divisi / Tim</h3>
                <p class="text-sm text-slate-500 mt-0.5">Proporsi aktivitas logbook per unit tim.</p>
            </div>

            @if($hasTimData)
                <div class="relative h-56 w-full flex items-center justify-center my-auto">
                    <canvas id="divisiChart"></canvas>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-xs text-slate-600">
                    @php
                        $timPalette = ['#0284C7', '#059669', '#0F172A', '#64748B', '#38BDF8', '#94A3B8'];
                        $timIndex = 0;
                    @endphp
                    @foreach($timDistribution as $namaTim => $total)
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $timPalette[$timIndex % count($timPalette)] }}"></span>
                            <span class="font-medium text-slate-700">{{ $namaTim }}</span>
                            <span class="text-slate-400">({{ $total }})</span>
                        </div>
                        @php $timIndex++; @endphp
                    @endforeach
                </div>
            @else
                <div class="h-64 flex flex-col items-center justify-center text-center p-6 bg-[#F8FAFC] rounded-xl border border-dashed border-slate-200">
                    <p class="text-sm font-semibold text-[#0F172A]">Belum Ada Data Logbook</p>
                    <p class="text-xs text-slate-500 mt-1 max-w-xs">Proporsi divisi muncul saat logbook kegiatan masuk.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Presensi Terkini & Perguruan Tinggi Asal --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-semibold text-[#0F172A]">Presensi Masuk Terkini</h3>
                    <p class="text-sm text-slate-500 mt-0.5">Aktivitas kehadiran mahasiswa magang terbaru.</p>
                </div>
                <a href="{{ route('admin.presensi.index') }}" class="text-sm font-medium text-[#0284C7] hover:text-[#0369A1]">
                    Semua presensi &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($presensiTerbaru as $p)
                    @php
                        $userP = $p->user;
                        $statusP = $p->status?->value ?? (string) $p->status;
                        $badgeStyle = match($statusP) {
                            'hadir' => 'bg-[#ECFDF5] text-[#059669]',
                            'terlambat' => 'bg-[#F0F9FF] text-[#0284C7]',
                            'izin' => 'bg-slate-100 text-slate-700',
                            default => 'bg-slate-200 text-[#0F172A]',
                        };
                    @endphp
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="text-sm font-semibold text-[#0F172A] truncate">{{ $userP->name ?? '-' }}</h4>
                            <p class="text-xs text-slate-500 truncate mt-0.5">
                                {{ $userP->mahasiswaProfile->universitas ?? '-' }} •
                                <span class="capitalize">{{ str_replace('_', ' ', $p->tipe_presensi ?? 'kantor') }}</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <span class="text-sm font-semibold text-[#0F172A] tabular-nums">
                                    {{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-' }}
                                </span>
                                <span class="block text-xs text-slate-400">
                                    {{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M') }}
                                </span>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeStyle }}">
                                {{ ucfirst($statusP) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-500 text-sm">
                        Belum ada presensi tercatat hari ini.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-semibold text-[#0F172A]">Perguruan Tinggi Asal</h3>
                        <p class="text-sm text-slate-500 mt-0.5">Sebaran universitas aktif.</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-[#F8FAFC] text-slate-700 rounded-lg border border-slate-200">
                        {{ $totalMahasiswa }} Mhs
                    </span>
                </div>

                <div class="space-y-4">
                    @forelse($topUniversitas as $idx => $univ)
                        @php
                            $pct = $totalMahasiswa > 0 ? round(($univ->total / $totalMahasiswa) * 100) : 0;
                            $barColors = ['bg-[#0284C7]', 'bg-[#059669]', 'bg-slate-600', 'bg-slate-400'];
                            $color = $barColors[$idx % count($barColors)];
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-sm gap-2">
                                <span class="font-medium text-[#0F172A] truncate" title="{{ $univ->universitas }}">
                                    {{ $univ->universitas }}
                                </span>
                                <span class="text-slate-500 text-xs shrink-0 tabular-nums">{{ $univ->total }} orang ({{ $pct }}%)</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $color }} transition-all duration-700" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-500 text-sm">
                            Belum ada data perguruan tinggi aktif.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.mahasiswa.index') }}"
                   class="w-full flex items-center justify-center py-2.5 px-4 theme-btn-primary rounded-xl text-sm font-semibold">
                    Lihat Rekap Mahasiswa
                </a>
            </div>
        </div>
    </div>

    {{-- Rekap Capaian Fase GSBPM per Mahasiswa --}}
    <x-gsbpm-rekap-card :items="$gsbpmMahasiswa ?? collect()" :logbook-url="route('admin.logbook.index')" />

</div>

<script>
    function liveClock() {
        return {
            timeString: '',
            dateString: '',
            greeting: 'Selamat Bekerja',
            init() {
                const update = () => {
                    const now = new Date();
                    this.timeString = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
                    this.dateString = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                    const hour = now.getHours();
                    if (hour >= 4 && hour < 11) this.greeting = 'Selamat Pagi';
                    else if (hour >= 11 && hour < 15) this.greeting = 'Selamat Siang';
                    else if (hour >= 15 && hour < 18) this.greeting = 'Selamat Sore';
                    else this.greeting = 'Selamat Malam';
                };
                update();
                setInterval(update, 1000);
            }
        };
    }

    function animatedCounter(target) {
        return {
            target: target || 0,
            current: 0,
            init() {
                if (this.target <= 0) {
                    this.current = 0;
                    return;
                }
                const steps = 24;
                const stepVal = Math.ceil(this.target / steps);
                let currentStep = 0;
                const timer = setInterval(() => {
                    currentStep++;
                    this.current = Math.min(this.target, currentStep * stepVal);
                    if (this.current >= this.target) {
                        this.current = this.target;
                        clearInterval(timer);
                    }
                }, 30);
            }
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        const ctxKehadiran = document.getElementById('kehadiranChart')?.getContext('2d');
        if (ctxKehadiran) {
            const gradHadir = ctxKehadiran.createLinearGradient(0, 0, 0, 260);
            gradHadir.addColorStop(0, 'rgba(5, 150, 105, 0.18)');
            gradHadir.addColorStop(1, 'rgba(5, 150, 105, 0.00)');

            new Chart(ctxKehadiran, {
                type: 'line',
                data: {
                    labels: @json($trendLabels),
                    datasets: [
                        {
                            label: 'Hadir Tepat Waktu',
                            data: @json($trendHadir),
                            borderColor: '#059669',
                            backgroundColor: gradHadir,
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3.5,
                            pointBackgroundColor: '#059669',
                        },
                        {
                            label: 'Terlambat',
                            data: @json($trendTerlambat),
                            borderColor: '#0284C7',
                            backgroundColor: 'rgba(2, 132, 199, 0.08)',
                            borderWidth: 2,
                            fill: false,
                            tension: 0.35,
                            pointRadius: 3.5,
                            pointBackgroundColor: '#0284C7',
                        },
                        {
                            label: 'Izin / Sakit',
                            data: @json($trendIzin),
                            borderColor: '#64748B',
                            borderDash: [5, 5],
                            borderWidth: 2,
                            fill: false,
                            tension: 0.35,
                            pointRadius: 3,
                            pointBackgroundColor: '#64748B',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleFont: { size: 12, family: 'Poppins' },
                            bodyFont: { size: 12, family: 'Poppins' },
                            padding: 10,
                            cornerRadius: 8,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, font: { size: 11, family: 'Poppins' }, color: '#64748B' },
                            grid: { color: '#F1F5F9' }
                        },
                        x: {
                            ticks: { font: { size: 11, family: 'Poppins' }, color: '#64748B' },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        const ctxDivisi = document.getElementById('divisiChart')?.getContext('2d');
        if (ctxDivisi) {
            const timData = @json($timDistribution);
            const labels = Object.keys(timData);
            const dataValues = Object.values(timData);
            const palette = ['#0284C7', '#059669', '#0F172A', '#64748B', '#38BDF8', '#94A3B8'];
            const colors = labels.map((_, i) => palette[i % palette.length]);

            new Chart(ctxDivisi, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: dataValues,
                        backgroundColor: colors,
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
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
        }
    });
</script>
@endsection
