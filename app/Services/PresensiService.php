<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\Pengaturan;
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
}
