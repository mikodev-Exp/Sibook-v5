<?php

namespace App\Services;

use App\Models\KelompokKuota;
use App\Models\Magang;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class KuotaMagang
{
    /**
     * Menghitung ringkasan terpakai dan sisa kuota per kelompok kuota.
     * Aturan peserta magang aktif: magangs.status = 'active' DAN tanggal_selesai >= hari ini.
     *
     * @return Collection
     */
    public static function ringkasan(): Collection
    {
        $today = Carbon::today()->toDateString();

        // Ambil kelompok kuota beserta jurusannya
        $groups = KelompokKuota::with('jurusans')->orderBy('urutan')->orderBy('nama')->get();
        if ($groups->isEmpty()) {
            return collect();
        }

        $catchAll = $groups->firstWhere('is_catch_all', true);

        // Inisialisasi hitungan terpakai per kelompok
        $counts = [];
        foreach ($groups as $g) {
            $counts[$g->id] = 0;
        }

        // Ambil peserta magang aktif: status = 'active' DAN tanggal_selesai >= hari ini
        $activeMagangs = Magang::query()
            ->where('status', 'active')
            ->whereDate('tanggal_selesai', '>=', $today)
            ->with(['user.mahasiswaProfile.rumpunJurusan'])
            ->get();

        foreach ($activeMagangs as $magang) {
            $profile = $magang->user?->mahasiswaProfile;
            $matchedGroupId = null;

            if ($profile) {
                // 1. Cek langsung via relasi jurusan_id
                if ($profile->jurusan_id) {
                    $jurusan = $profile->rumpunJurusan;
                    if ($jurusan && $jurusan->kelompok_kuota_id) {
                        $matchedGroupId = $jurusan->kelompok_kuota_id;
                    }
                }

                // 2. Jika belum cocok, cari berdasarkan string nama program studi / jurusan
                if (! $matchedGroupId) {
                    $prodi = strtolower(trim($profile->program_studi ?? $profile->jurusan ?? ''));
                    if ($prodi !== '' && $prodi !== '-') {
                        foreach ($groups as $group) {
                            if ($group->is_catch_all) {
                                continue;
                            }
                            foreach ($group->jurusans as $major) {
                                $majorName = strtolower(trim($major->nama));
                                if ($majorName !== '' && ($prodi === $majorName || str_contains($prodi, $majorName) || str_contains($majorName, $prodi))) {
                                    $matchedGroupId = $group->id;
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }

            // Fallback ke kelompok Lainnya (catch-all) jika tidak cocok
            if (! $matchedGroupId && $catchAll) {
                $matchedGroupId = $catchAll->id;
            }

            if ($matchedGroupId && isset($counts[$matchedGroupId])) {
                $counts[$matchedGroupId]++;
            }
        }

        // Susun collection ringkasan per kelompok
        return $groups->map(function ($group) use ($counts) {
            $terpakai = $counts[$group->id] ?? 0;
            $kuota = (int) $group->kuota;
            $sisa = max(0, $kuota - $terpakai);
            $persentase = $kuota > 0 ? (int) min(100, round(($terpakai / $kuota) * 100)) : 0;
            $isFull = $terpakai >= $kuota;

            $statusColor = 'green';
            if ($sisa <= 0) {
                $statusColor = 'red';
            } elseif ($kuota > 0 && ($sisa / $kuota) <= 0.3) {
                $statusColor = 'yellow';
            }

            return (object) [
                'id' => $group->id,
                'nama' => $group->nama,
                'kuota' => $kuota,
                'terpakai' => $terpakai,
                'aktif' => $terpakai,
                'sisa' => $sisa,
                'persentase' => $persentase,
                'is_full' => $isFull,
                'status_color' => $statusColor,
            ];
        });
    }

    /**
     * Hitung total seluruh peserta magang aktif.
     */
    public static function totalPesertaAktif(): int
    {
        $today = Carbon::today()->toDateString();

        return Magang::query()
            ->where('status', 'active')
            ->whereDate('tanggal_selesai', '>=', $today)
            ->count();
    }
}
