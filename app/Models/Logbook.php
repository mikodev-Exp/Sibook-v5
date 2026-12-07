<?php

namespace App\Models;

use App\Enums\StatusLogbook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Logbook extends Model
{
    public const GSBPM_OPTIONS = [
        'Specify Needs',
        'Design',
        'Build',
        'Collect',
        'Process',
        'Analyse',
        'Disseminate',
        'Evaluate',
        'Lainnya',
    ];

    protected $fillable = [
        'user_id',
        'tanggal',
        'kegiatan',
        'deskripsi',
        'status',
        'verified_by',
        'verified_at',
        'catatan_verifikator',
        'tim',
        'jenis_gsbpm',
        'jam_mulai',
        'jam_selesai',
        'link_bukti',
        'parent_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'     => 'date',
            'status'      => StatusLogbook::class,
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Ini fungsi yang tadi hilang/salah tempat
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Logbook::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Logbook::class, 'parent_id')->orderBy('tanggal', 'asc');
    }

    /**
     * Ubah string waktu (HH:MM atau HH:MM:SS) menjadi total menit dari 00:00.
     */
    public static function parseTimeToMinutes(?string $time): ?int
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        if (! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($time), $matches)) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        return ($hours * 60) + $minutes;
    }

    /**
     * Format total menit menjadi string HH:MM.
     */
    public static function formatMinutesToTime(int $minutes): string
    {
        $clamped = max(0, min($minutes, 1439));

        return sprintf('%02d:%02d', intdiv($clamped, 60), $clamped % 60);
    }

    /**
     * Hitung rentang menit [blockStart, blockEnd) yang dianggap terpakai pada blok jam penuh.
     * Contoh: 08:00 - 11:00 mengunci jam 08 s/d 11 ([480, 720)), sehingga jam berikutnya minimal 12:00.
     *
     * @return array{0: int, 1: int}|null
     */
    public static function blockedIntervalMinutes(?string $jamMulai, ?string $jamSelesai = null): ?array
    {
        $startMinutes = self::parseTimeToMinutes($jamMulai);
        if ($startMinutes === null) {
            return null;
        }

        $blockStart = intdiv($startMinutes, 60) * 60;
        $endMinutes = self::parseTimeToMinutes($jamSelesai);

        if ($endMinutes !== null) {
            $blockEnd = (intdiv($endMinutes, 60) + 1) * 60;
        } else {
            // Draf tanpa jam_selesai tetap mengunci jam dimulainya aktivitas
            $blockEnd = $blockStart + 60;
        }

        return [$blockStart, min(max($blockEnd, $blockStart + 60), 1440)];
    }

    /**
     * Cari entri logbook milik user pada tanggal tertentu yang bentrok dengan rentang jam baru.
     */
    public static function findTimeConflict(
        int $userId,
        string $tanggal,
        string $jamMulai,
        ?string $jamSelesai = null,
        ?int $ignoreId = null
    ): ?self {
        $candidate = self::blockedIntervalMinutes($jamMulai, $jamSelesai);
        if ($candidate === null) {
            return null;
        }

        [$candStart, $candEnd] = $candidate;

        $entries = self::where('user_id', $userId)
            ->whereDate('tanggal', $tanggal)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderBy('jam_mulai')
            ->get();

        foreach ($entries as $entry) {
            $existing = self::blockedIntervalMinutes($entry->jam_mulai, $entry->jam_selesai);
            if ($existing === null) {
                continue;
            }

            [$exStart, $exEnd] = $existing;
            if ($candStart < $exEnd && $candEnd > $exStart) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Susun pesan error yang jelas saat terjadi bentrok jam logbook.
     */
    public static function buildConflictMessage(self $conflict): string
    {
        $startLabel = $conflict->jam_mulai ? substr($conflict->jam_mulai, 0, 5) : '-';
        $endLabel = $conflict->jam_selesai ? substr($conflict->jam_selesai, 0, 5) : null;
        $interval = self::blockedIntervalMinutes($conflict->jam_mulai, $conflict->jam_selesai);
        $blockEnd = $interval[1] ?? null;

        if ($endLabel !== null) {
            $base = "Jam yang dipilih bentrok dengan kegiatan \"{$conflict->kegiatan}\" ({$startLabel} - {$endLabel}).";
            if ($blockEnd !== null && $blockEnd < 1440) {
                $nextStart = self::formatMinutesToTime($blockEnd);

                return "{$base} Jam yang sudah terisi tidak dapat digunakan kembali; kegiatan berikutnya baru dapat dimulai pukul {$nextStart}.";
            }

            return "{$base} Tidak ada slot jam tersisa setelah jam selesai tersebut pada tanggal yang sama.";
        }

        return "Jam yang dipilih bentrok dengan draf kegiatan \"{$conflict->kegiatan}\" yang dimulai pukul {$startLabel}. Silakan pilih jam lain atau selesaikan draf tersebut terlebih dahulu.";
    }

    /**
     * Ringkasan slot jam yang sudah terisi per tanggal (YYYY-MM-DD) beserta rekomendasi jam mulai berikutnya.
     *
     * @return array<string, array{slots: array<int, array<string, mixed>>, next_start: string}>
     */
    public static function occupiedSummaryByDate(int $userId): array
    {
        $entries = self::where('user_id', $userId)
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai', 'asc')
            ->get(['id', 'tanggal', 'jam_mulai', 'jam_selesai']);

        $grouped = [];

        foreach ($entries as $entry) {
            if (! $entry->tanggal) {
                continue;
            }

            $dateKey = $entry->tanggal->format('Y-m-d');
            $interval = self::blockedIntervalMinutes($entry->jam_mulai, $entry->jam_selesai);
            $blockEnd = $interval[1] ?? (8 * 60);

            if (! isset($grouped[$dateKey])) {
                $grouped[$dateKey] = [
                    'slots' => [],
                    'max_block_end' => 0,
                ];
            }

            $grouped[$dateKey]['slots'][] = [
                'id' => $entry->id,
                'jam_mulai' => $entry->jam_mulai ? substr($entry->jam_mulai, 0, 5) : '-',
                'jam_selesai' => $entry->jam_selesai ? substr($entry->jam_selesai, 0, 5) : null,
                'next_start' => $blockEnd < 1440 ? self::formatMinutesToTime($blockEnd) : null,
            ];

            if ($blockEnd > $grouped[$dateKey]['max_block_end']) {
                $grouped[$dateKey]['max_block_end'] = $blockEnd;
            }
        }

        $result = [];
        foreach ($grouped as $dateKey => $info) {
            $maxEnd = $info['max_block_end'];
            $result[$dateKey] = [
                'slots' => $info['slots'],
                'next_start' => ($maxEnd > 0 && $maxEnd < 1440)
                    ? self::formatMinutesToTime($maxEnd)
                    : ($maxEnd >= 1440 ? '' : '08:00'),
            ];
        }

        return $result;
    }
}