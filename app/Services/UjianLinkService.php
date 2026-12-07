<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\PermohonanMagang;

class UjianLinkService
{
    public const SETTING_KEY = 'ujian.links_tkd';
    public const SETTING_SPS_KEY = 'ujian.links_sps';
    public const MAX_SLOTS = 4;

    /**
     * Ambil daftar 4 slot link Tes Kemampuan Dasar [1 => url|null, ..., 4 => url|null].
     *
     * @return array<int, string>
     */
    public static function getLinks(): array
    {
        return self::readSlotLinks(self::SETTING_KEY);
    }

    /**
     * Ambil daftar 4 slot Link SPS [1 => url, ..., 4 => url].
     *
     * @return array<int, string>
     */
    public static function getSpsLinks(): array
    {
        return self::readSlotLinks(self::SETTING_SPS_KEY);
    }

    /**
     * Baca dan normalisasi slot URL 1..4 dari tabel pengaturan.
     *
     * @return array<int, string>
     */
    protected static function readSlotLinks(string $settingKey): array
    {
        $raw = Pengaturan::get($settingKey, []);
        if (!is_array($raw)) {
            $raw = [];
        }

        $links = [];
        for ($slot = 1; $slot <= self::MAX_SLOTS; $slot++) {
            $val = $raw[(string) $slot] ?? $raw[$slot] ?? $raw[$slot - 1] ?? '';
            $links[$slot] = is_string($val) ? trim($val) : '';
        }

        return $links;
    }

    /**
     * Ambil hanya slot link yang terisi (non-empty) [slot => url].
     *
     * @return array<int, string>
     */
    public static function getActiveLinks(): array
    {
        return array_filter(self::getLinks(), fn (string $url) => $url !== '');
    }

    /**
     * Simpan 4 slot link ke pengaturan dan langsung sinkronkan ke semua permohonan.
     *
     * @param array<int|string, string|null> $inputLinks
     */
    public static function saveLinks(array $inputLinks): int
    {
        self::persistSlotLinks(self::SETTING_KEY, $inputLinks);

        return self::syncAllPermohonanLinks();
    }

    /**
     * Simpan 4 slot Link SPS yang berpasangan dengan masing-masing Link Ujian.
     *
     * @param array<int|string, string|null> $inputSpsLinks
     */
    public static function saveSpsLinks(array $inputSpsLinks): void
    {
        self::persistSlotLinks(self::SETTING_SPS_KEY, $inputSpsLinks);
    }

    /**
     * Normalisasi lalu simpan slot URL 1..4 ke tabel pengaturan.
     *
     * @param array<int|string, string|null> $inputLinks
     */
    protected static function persistSlotLinks(string $settingKey, array $inputLinks): void
    {
        $normalized = [];
        for ($slot = 1; $slot <= self::MAX_SLOTS; $slot++) {
            $rawVal = $inputLinks[$slot] ?? $inputLinks[(string) $slot] ?? '';
            $normalized[(string) $slot] = is_string($rawVal) ? trim($rawVal) : '';
        }

        Pengaturan::set($settingKey, $normalized, 'json', 'ujian');
    }

    /**
     * Pilih 1 link secara acak dari slot aktif lalu simpan ke permohonan.
     */
    public static function assignRandomLink(PermohonanMagang $permohonan): ?string
    {
        $active = self::getActiveLinks();
        if (empty($active)) {
            if ($permohonan->link_ujian_slot !== null || $permohonan->link_ujian !== null) {
                $permohonan->update([
                    'link_ujian_slot' => null,
                    'link_ujian' => null,
                ]);
            }

            return null;
        }

        $randomSlot = array_rand($active);
        $randomUrl = $active[$randomSlot];

        $permohonan->update([
            'link_ujian_slot' => (int) $randomSlot,
            'link_ujian' => $randomUrl,
        ]);

        return $randomUrl;
    }

    /**
     * Sinkronkan seluruh permohonan agar selalu mengikuti link terbaru yang disimpan Super Admin.
     */
    public static function syncAllPermohonanLinks(): int
    {
        $active = self::getActiveLinks();
        $updated = 0;

        PermohonanMagang::query()->chunkById(100, function ($items) use ($active, &$updated) {
            foreach ($items as $item) {
                if (empty($active)) {
                    if ($item->link_ujian_slot !== null || $item->link_ujian !== null) {
                        $item->update([
                            'link_ujian_slot' => null,
                            'link_ujian' => null,
                        ]);
                        $updated++;
                    }
                    continue;
                }

                $currentSlot = (int) $item->link_ujian_slot;
                if ($currentSlot >= 1 && isset($active[$currentSlot])) {
                    $newUrl = $active[$currentSlot];
                    if ($item->link_ujian !== $newUrl) {
                        $item->update(['link_ujian' => $newUrl]);
                        $updated++;
                    }
                } else {
                    self::assignRandomLink($item);
                    $updated++;
                }
            }
        });

        return $updated;
    }

    /**
     * Pastikan permohonan memiliki link yang sinkron dengan pengaturan terbaru.
     */
    public static function resolveLinkFor(PermohonanMagang $permohonan): ?string
    {
        $active = self::getActiveLinks();
        if (empty($active)) {
            if ($permohonan->link_ujian !== null || $permohonan->link_ujian_slot !== null) {
                $permohonan->update([
                    'link_ujian_slot' => null,
                    'link_ujian' => null,
                ]);
            }

            return null;
        }

        $slot = (int) $permohonan->link_ujian_slot;
        if ($slot >= 1 && isset($active[$slot])) {
            $expectedUrl = $active[$slot];
            if ($permohonan->link_ujian !== $expectedUrl) {
                $permohonan->update(['link_ujian' => $expectedUrl]);
            }

            return $expectedUrl;
        }

        return self::assignRandomLink($permohonan);
    }
}
