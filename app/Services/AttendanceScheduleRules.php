<?php

namespace App\Services;

use Carbon\CarbonInterface;

final class AttendanceScheduleRules
{
    public static function resolve(object $base, iterable $rows, int $userId, CarbonInterface $date): array
    {
        $day = $date->toDateString();
        $keys = ['global', 'hari-'.$date->dayOfWeekIso, 'peserta-'.$userId];
        $latest = [];
        foreach ($rows as $row) {
            if (!in_array($row->kunci, $keys, true) || $row->mulai > $day) continue;
            if (!isset($latest[$row->kunci]) || $row->mulai > $latest[$row->kunci]->mulai) {
                $latest[$row->kunci] = $row;
            }
        }
        $selected = $base;
        $source = 'umum';
        foreach ($keys as $i => $key) {
            $row = $latest[$key] ?? null;
            if (!$row || !$row->aktif || ($row->selesai !== null && $row->selesai < $day)) continue;
            $selected = $row;
            $source = ['umum', 'hari_khusus', 'individu'][$i];
        }
        return [
            'buka' => substr($selected->jam_buka ?? '00:00', 0, 5),
            'masuk' => substr($selected->jam_masuk, 0, 5),
            'pulang' => substr($selected->jam_pulang, 0, 5),
            'toleransi' => (int) $selected->toleransi_menit,
            'sumber' => $source,
        ];
    }

    public static function label(string $source): string
    {
        return match ($source) {
            'tanggal_khusus' => 'Hari Kerja Khusus',
            'individu' => 'Jadwal individu',
            'hari_khusus' => 'Jadwal khusus hari',
            default => 'Jadwal global',
        };
    }

    public static function overlap(string $start, string $end, string $otherStart, string $otherEnd): bool
    {
        return $start <= $otherEnd && $end >= $otherStart;
    }
}
