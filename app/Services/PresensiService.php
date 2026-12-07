<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\Pengaturan;
use App\Models\User;
use Carbon\Carbon;

class PresensiService
{
    /**
     * Ambil batas jam masuk (format H:i, misal: '07:30')
     */
    public function getJamMasukBatas(): string
    {
        $raw = Pengaturan::get('presensi.jam_masuk_batas', '07:30');
        // Pastikan hanya format H:i (tanpa detik untuk tampilan UI/Label/Excel)
        return substr((string) $raw, 0, 5);
    }

    /**
     * Ambil toleransi detik (default 15 detik)
     */
    public function getToleransiDetik(): int
    {
        return (int) Pengaturan::get('presensi.toleransi_detik', 15);
    }

    /**
     * Ambil jam pulang minimal (misal: '16:00')
     */
    public function getJamPulangMin(): string
    {
        $raw = Pengaturan::get('presensi.jam_pulang_min', '16:00');
        return substr((string) $raw, 0, 5);
    }

    /**
     * Ambil rasio konversi jam lembur (default: 1.0)
     */
    public function getLemburRasioKonversi(): float
    {
        return (float) Pengaturan::get('presensi.lembur_rasio_konversi', 1.0);
    }

    /**
     * Ambil minimal sesi lembur agar dapat dikonversi (default: 1)
     */
    public function getLemburMinSesi(): int
    {
        return (int) Pengaturan::get('presensi.lembur_min_sesi', 1);
    }

    /**
     * Ambil batas efektif dengan toleransi detik (misal: '07:30:15')
     */
    public function getBatasEfektifString(): string
    {
        $batas = $this->getJamMasukBatas();
        $toleransi = $this->getToleransiDetik();

        $parts = explode(':', $batas);
        $jam = (int) ($parts[0] ?? 7);
        $menit = (int) ($parts[1] ?? 30);

        $totalDetik = ($jam * 3600) + ($menit * 60) + $toleransi;
        $h = floor($totalDetik / 3600);
        $m = floor(($totalDetik % 3600) / 60);
        $s = $totalDetik % 60;

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    /**
     * Ambil total detik dari batas efektif sejak tengah malam (07:30:15 = 27015 detik)
     */
    public function getBatasEfektifDetik(): int
    {
        $batasStr = $this->getBatasEfektifString();
        return $this->timeStringToSeconds($batasStr);
    }

    /**
     * Konversi format H:i:s atau H:i ke detik dari tengah malam
     */
    public function timeStringToSeconds(string $timeStr): int
    {
        $parts = explode(':', trim($timeStr));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);

        return ($h * 3600) + ($m * 60) + $s;
    }

    /**
     * Hitung status datang ('hadir' atau 'terlambat')
     * Datang <= 07:30:15 adalah Tepat Waktu ('hadir'), > 07:30:15 adalah Terlambat ('terlambat')
     */
    public function hitungStatusMasuk(string|\DateTimeInterface $jamMasuk): string
    {
        $timeStr = $jamMasuk instanceof \DateTimeInterface ? $jamMasuk->format('H:i:s') : $jamMasuk;
        $detikMasuk = $this->timeStringToSeconds($timeStr);
        $batasDetik = $this->getBatasEfektifDetik();

        return $detikMasuk > $batasDetik ? 'terlambat' : 'hadir';
    }

    /**
     * Label status datang untuk Excel/Laporan ('Tepat Waktu' atau 'Terlambat')
     */
    public function labelStatusMasuk(string|\DateTimeInterface $jamMasuk): string
    {
        return $this->hitungStatusMasuk($jamMasuk) === 'terlambat' ? 'Terlambat' : 'Tepat Waktu';
    }

    /**
     * Hitung selisih keterlambatan dalam detik: MAX(0, jam_masuk - batas_efektif)
     */
    public function hitungKeterlambatanDetik(string|\DateTimeInterface $jamMasuk): int
    {
        $timeStr = $jamMasuk instanceof \DateTimeInterface ? $jamMasuk->format('H:i:s') : $jamMasuk;
        $detikMasuk = $this->timeStringToSeconds($timeStr);
        $batasDetik = $this->getBatasEfektifDetik();

        return max(0, $detikMasuk - $batasDetik);
    }

    /**
     * Pecah keterlambatan menjadi komponen JAM, MENIT, DETIK
     */
    public function hitungKeterlambatanParts(string|\DateTimeInterface $jamMasuk): array
    {
        $selisih = $this->hitungKeterlambatanDetik($jamMasuk);
        $jam = (int) floor($selisih / 3600);
        $menit = (int) floor(($selisih % 3600) / 60);
        $detik = (int) ($selisih % 60);

        return [
            'jam'         => $jam,
            'menit'       => $menit,
            'detik'       => $detik,
            'total_detik' => $selisih,
        ];
    }

    /**
     * Hitung status pulang ('Pulang Cepat', 'Tepat Waktu', atau '-')
     */
    public function hitungStatusPulang(?string $jamPulang): string
    {
        if (!$jamPulang || trim($jamPulang) === '' || trim($jamPulang) === '-') {
            return '-';
        }

        $detikPulang = $this->timeStringToSeconds($jamPulang);
        $detikMin = $this->timeStringToSeconds($this->getJamPulangMin() . ':00');

        return $detikPulang < $detikMin ? 'Pulang Cepat' : 'Tepat Waktu';
    }

    /**
     * Cek apakah suatu tanggal adalah hari libur nasional atau weekend
     */
    public function isHariLibur(string|\DateTimeInterface $tanggal): bool
    {
        $carbon = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        // Weekend (Sabtu / Minggu)
        if ($carbon->isWeekend()) {
            return true;
        }

        $dateStr = $carbon->format('Y-m-d');
        return HariLibur::where('tanggal', $dateStr)->exists();
    }

    /**
     * Cek apakah hari libur nasional (bukan weekend)
     */
    public function isLiburNasional(string|\DateTimeInterface $tanggal): bool
    {
        $carbon = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);
        $dateStr = $carbon->format('Y-m-d');

        return HariLibur::where('tanggal', $dateStr)->exists();
    }

    /**
     * Ambil keterangan hari libur nasional jika ada
     */
    public function getKeteranganLibur(string|\DateTimeInterface $tanggal): ?string
    {
        $carbon = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);
        $dateStr = $carbon->format('Y-m-d');

        $libur = HariLibur::where('tanggal', $dateStr)->first();
        return $libur ? $libur->keterangan : null;
    }

    /**
     * Hitung ringkasan kekurangan jam kerja (keterlambatan + ketidakhadiran - kompensasi lembur)
     * serta statistik pie chart kehadiran (Tepat Waktu vs Terlambat) untuk seorang mahasiswa.
     *
     * @return array<string, mixed>
     */
    public function hitungRingkasanMahasiswa(User $user, ?Carbon $asOf = null): array
    {
        $asOfDay = ($asOf ? $asOf->copy() : today())->startOfDay();

        $presensis = $user->presensis()
            ->orderBy('tanggal', 'asc')
            ->get();

        $approvedLeaves = $user->perizinans()
            ->where('status', 'approved')
            ->get();

        $approvedLeaveDates = [];
        foreach ($approvedLeaves as $lv) {
            if (! $lv->tanggal_mulai || ! $lv->tanggal_selesai) {
                continue;
            }
            $c = Carbon::parse($lv->tanggal_mulai)->startOfDay();
            $cEnd = Carbon::parse($lv->tanggal_selesai)->startOfDay();
            while ($c->lte($cEnd)) {
                $approvedLeaveDates[$c->format('Y-m-d')] = true;
                $c->addDay();
            }
        }

        $tepatWaktu = 0;
        $terlambat = 0;
        $terlambatDetik = 0;
        $hadirDates = [];

        foreach ($presensis as $p) {
            $dateStr = $p->tanggal ? Carbon::parse($p->tanggal)->format('Y-m-d') : null;
            $statusVal = $p->status instanceof \BackedEnum ? $p->status->value : (string) $p->status;

            if ($statusVal === 'izin' && $dateStr) {
                $approvedLeaveDates[$dateStr] = true;
            } elseif ($dateStr) {
                $hadirDates[$dateStr] = true;
            }

            if ($p->jam_masuk) {
                if ($this->hitungStatusMasuk($p->jam_masuk) === 'terlambat') {
                    $terlambat++;
                    $terlambatDetik += $this->hitungKeterlambatanDetik($p->jam_masuk);
                } else {
                    $tepatWaktu++;
                }
            } elseif ($statusVal === 'terlambat') {
                $terlambat++;
            } elseif ($statusVal === 'hadir') {
                $tepatWaktu++;
            }
        }

        // Hitung hari kerja tanpa keterangan (7.5 jam / 27000 detik per hari, sesuai ExportRekapService)
        $hariTidakHadir = 0;
        $hariKerjaPeriode = 0;
        $hariIzinPeriode = 0;
        $magang = $user->magang;
        if ($magang && $magang->tanggal_mulai && $magang->tanggal_selesai) {
            $startDate = Carbon::parse($magang->tanggal_mulai)->startOfDay();
            $magangEnd = Carbon::parse($magang->tanggal_selesai)->startOfDay();
            // Hari berjalan tidak dihitung alpa sebelum hari kerja berakhir
            $absentEnd = $asOfDay->gt($magangEnd) ? $magangEnd : $asOfDay->copy()->subDay();

            if ($absentEnd->gte($startDate)) {
                $cursor = $startDate->copy();
                while ($cursor->lte($absentEnd)) {
                    if (! $cursor->isWeekend() && ! $this->isLiburNasional($cursor)) {
                        $hariKerjaPeriode++;
                        $dStr = $cursor->format('Y-m-d');
                        if (isset($approvedLeaveDates[$dStr]) && ! isset($hadirDates[$dStr])) {
                            $hariIzinPeriode++;
                        } elseif (! isset($hadirDates[$dStr]) && ! isset($approvedLeaveDates[$dStr])) {
                            $hariTidakHadir++;
                        }
                    }
                    $cursor->addDay();
                }
            }

            // Jika hari ini aktif & mahasiswa sudah presensi/izin hari ini, ikutkan dalam hari kerja berjalan
            if ($asOfDay->gte($startDate) && $asOfDay->lte($magangEnd)
                && ! $asOfDay->isWeekend() && ! $this->isLiburNasional($asOfDay)) {
                $todayStr = $asOfDay->format('Y-m-d');
                if (isset($hadirDates[$todayStr]) || isset($approvedLeaveDates[$todayStr])) {
                    $hariKerjaPeriode++;
                    if (isset($approvedLeaveDates[$todayStr]) && ! isset($hadirDates[$todayStr])) {
                        $hariIzinPeriode++;
                    }
                }
            }
        }

        $hariHadir = count($hadirDates);
        $hariKerjaEfektif = max($hariKerjaPeriode, $hariHadir);
        $persentaseKehadiran = $hariKerjaEfektif > 0
            ? min(100.0, round(($hariHadir / $hariKerjaEfektif) * 100, 1))
            : 0.0;

        $tidakHadirDetik = $hariTidakHadir * 27000;
        $sebelumKompensasiDetik = $terlambatDetik + $tidakHadirDetik;

        // Kompensasi dari lembur selesai yang memiliki bukti foto (sesuai ExportRekapService)
        $lemburs = $user->presensiLemburs()
            ->where('status', 'selesai')
            ->whereNotNull('waktu_selesai')
            ->get();

        $lemburDihitung = $lemburs->filter(fn ($l) => ! empty(trim((string) $l->link_bukti_foto)));
        $lemburMenit = 0;
        if ($lemburDihitung->count() >= $this->getLemburMinSesi()) {
            foreach ($lemburDihitung as $l) {
                $durasi = (int) $l->durasi_menit;
                if ($durasi <= 0 && $l->waktu_mulai && $l->waktu_selesai) {
                    $durasi = (int) Carbon::parse($l->waktu_mulai)->diffInMinutes(Carbon::parse($l->waktu_selesai));
                }
                $lemburMenit += max(0, $durasi);
            }
        }

        $kompensasiPotensiDetik = (int) round($lemburMenit * 60 * $this->getLemburRasioKonversi());
        $dikompensasiDetik = min($kompensasiPotensiDetik, $sebelumKompensasiDetik);
        $kekuranganAkhirDetik = max(0, $sebelumKompensasiDetik - $dikompensasiDetik);

        return [
            'kekurangan' => [
                'total_detik' => $kekuranganAkhirDetik,
                'sebelum_kompensasi_detik' => $sebelumKompensasiDetik,
                'terlambat_detik' => $terlambatDetik,
                'tidak_hadir_detik' => $tidakHadirDetik,
                'dikompensasi_detik' => $dikompensasiDetik,
                'hari_tidak_hadir' => $hariTidakHadir,
                'jam' => intdiv($kekuranganAkhirDetik, 3600),
                'menit' => intdiv($kekuranganAkhirDetik % 3600, 60),
                'detik' => $kekuranganAkhirDetik % 60,
                'total_jam_desimal' => round($kekuranganAkhirDetik / 3600, 2),
                'label' => $this->formatDurasiDetik($kekuranganAkhirDetik),
                'terlambat_label' => $this->formatDurasiDetik($terlambatDetik),
                'tidak_hadir_label' => $this->formatDurasiDetik($tidakHadirDetik),
                'kompensasi_label' => $this->formatDurasiDetik($dikompensasiDetik),
            ],
            'pie' => [
                'tepat_waktu' => $tepatWaktu,
                'terlambat' => $terlambat,
                'total' => $tepatWaktu + $terlambat,
                'persen_tepat_waktu' => ($tepatWaktu + $terlambat) > 0
                    ? round(($tepatWaktu / ($tepatWaktu + $terlambat)) * 100, 1)
                    : 0.0,
                'persen_terlambat' => ($tepatWaktu + $terlambat) > 0
                    ? round(($terlambat / ($tepatWaktu + $terlambat)) * 100, 1)
                    : 0.0,
            ],
            'kehadiran' => [
                'hari_hadir' => $hariHadir,
                'hari_izin' => $hariIzinPeriode,
                'hari_tidak_hadir' => $hariTidakHadir,
                'hari_kerja' => $hariKerjaEfektif,
                'persentase' => $persentaseKehadiran,
            ],
        ];
    }

    /**
     * Format durasi detik menjadi teks ringkas dalam bahasa Indonesia.
     */
    public function formatDurasiDetik(int $totalDetik): string
    {
        if ($totalDetik <= 0) {
            return '0 jam (Tertib)';
        }

        $jam = intdiv($totalDetik, 3600);
        $menit = intdiv($totalDetik % 3600, 60);
        $detik = $totalDetik % 60;

        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} menit";
        }

        if ($jam > 0) {
            return "{$jam} jam";
        }

        if ($menit > 0) {
            return "{$menit} menit";
        }

        return "{$detik} detik";
    }
}
