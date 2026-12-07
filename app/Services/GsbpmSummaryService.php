<?php

namespace App\Services;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Support\Collection;

class GsbpmSummaryService
{
    /**
     * Hitung rekap GSBPM untuk satu mahasiswa (seluruh 9 fase beserta total kemunculannya).
     *
     * @return array{total_macam: int, total_opsi: int, total_entri: int, counts: array<string, int>}
     */
    public static function forUser(User $user): array
    {
        $rawCounts = $user->logbooks()
            ->whereNotNull('jenis_gsbpm')
            ->where('jenis_gsbpm', '!=', '')
            ->selectRaw('jenis_gsbpm, COUNT(*) as total')
            ->groupBy('jenis_gsbpm')
            ->pluck('total', 'jenis_gsbpm')
            ->toArray();

        $counts = [];
        foreach (Logbook::GSBPM_OPTIONS as $option) {
            $counts[$option] = (int) ($rawCounts[$option] ?? 0);
        }

        // Sertakan label GSBPM tambahan di luar daftar standar jika ada di data lama
        foreach ($rawCounts as $label => $total) {
            if (!array_key_exists($label, $counts)) {
                $counts[$label] = (int) $total;
            }
        }

        $totalMacam = count(array_filter($counts, fn (int $qty) => $qty > 0));

        return [
            'total_macam' => $totalMacam,
            'total_opsi'  => count(Logbook::GSBPM_OPTIONS),
            'total_entri' => array_sum($counts),
            'counts'      => $counts,
        ];
    }

    /**
     * Hitung rekap GSBPM untuk seluruh mahasiswa magang dalam 1 query agregat (tanpa N+1).
     *
     * @return Collection<int, array{user: User, tim: string, total_macam: int, total_opsi: int, total_entri: int, counts: array<string, int>}>
     */
    public static function forAllMahasiswa(): Collection
    {
        $mahasiswas = User::role('mahasiswa')
            ->with(['mahasiswaProfile', 'magang.tim'])
            ->orderBy('name')
            ->get();

        if ($mahasiswas->isEmpty()) {
            return collect();
        }

        $grouped = Logbook::query()
            ->whereIn('user_id', $mahasiswas->pluck('id'))
            ->whereNotNull('jenis_gsbpm')
            ->where('jenis_gsbpm', '!=', '')
            ->selectRaw('user_id, jenis_gsbpm, COUNT(*) as total')
            ->groupBy('user_id', 'jenis_gsbpm')
            ->get()
            ->groupBy('user_id');

        $totalOpsi = count(Logbook::GSBPM_OPTIONS);

        return $mahasiswas->map(function (User $mhs) use ($grouped, $totalOpsi) {
            $userRows = $grouped->get($mhs->id, collect());
            $rawMap = $userRows->pluck('total', 'jenis_gsbpm')->toArray();

            $orderedCounts = [];
            foreach (Logbook::GSBPM_OPTIONS as $option) {
                if (!empty($rawMap[$option])) {
                    $orderedCounts[$option] = (int) $rawMap[$option];
                }
            }
            foreach ($rawMap as $label => $total) {
                if (!array_key_exists($label, $orderedCounts) && (int) $total > 0) {
                    $orderedCounts[$label] = (int) $total;
                }
            }

            return [
                'user'        => $mhs,
                'tim'         => $mhs->magang?->tim?->nama ?? '-',
                'total_macam' => count($orderedCounts),
                'total_opsi'  => $totalOpsi,
                'total_entri' => array_sum($orderedCounts),
                'counts'      => $orderedCounts,
            ];
        })->sortByDesc('total_entri')->values();
    }

    /**
     * Peta kelengkapan seluruh fase GSBPM per user ID (mengisi seluruh 9 opsi standar, termasuk nilai 0).
     *
     * @param  iterable<int>  $userIds
     * @return array<int, array{total_macam: int, total_opsi: int, total_entri: int, counts: array<string, int>}>
     */
    public static function mapByUserIds(iterable $userIds): array
    {
        $ids = collect($userIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $grouped = Logbook::query()
            ->whereIn('user_id', $ids)
            ->whereNotNull('jenis_gsbpm')
            ->where('jenis_gsbpm', '!=', '')
            ->selectRaw('user_id, jenis_gsbpm, COUNT(*) as total')
            ->groupBy('user_id', 'jenis_gsbpm')
            ->get()
            ->groupBy('user_id');

        $totalOpsi = count(Logbook::GSBPM_OPTIONS);
        $result = [];

        foreach ($ids as $id) {
            $rawCounts = $grouped->get($id, collect())
                ->pluck('total', 'jenis_gsbpm')
                ->toArray();

            $counts = [];
            foreach (Logbook::GSBPM_OPTIONS as $option) {
                $counts[$option] = (int) ($rawCounts[$option] ?? 0);
            }
            foreach ($rawCounts as $label => $total) {
                if (! array_key_exists($label, $counts)) {
                    $counts[$label] = (int) $total;
                }
            }

            $totalMacam = count(array_filter($counts, fn (int $qty) => $qty > 0));

            $result[(int) $id] = [
                'total_macam' => $totalMacam,
                'total_opsi'  => $totalOpsi,
                'total_entri' => array_sum($counts),
                'counts'      => $counts,
            ];
        }

        return $result;
    }
}
