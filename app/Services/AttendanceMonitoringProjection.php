<?php

namespace App\Services;

final class AttendanceMonitoringProjection
{
    public static function label(?string $source): string
    {
        return match ($source) {
            'umum' => 'Global', 'hari_khusus' => 'Hari Khusus', 'individu' => 'Individu', 'tanggal_khusus' => 'Hari Kerja Khusus',
            default => 'Tidak tercatat',
        };
    }

    public static function project($a, ?array $rule, bool $scheduled, bool $past, bool $missed, bool $pending): array
    {
        $source = $a?->sumber_jadwal;
        $recorded = in_array($source, ['umum', 'hari_khusus', 'individu', 'tanggal_khusus'], true);
        $normal = $a?->jadwal_pulang;
        $start = $a?->jadwal_masuk;
        $target = $a?->pulang_wajib_pada?->format('H:i');
        $compensation = $a?->kompensasi_diterapkan ? ($a->lupa_absen_masuk ? 60 : max(0, (int) $a->menit_terlambat)) : 0;
        $estimated = false;
        $excused = in_array($a?->status, ['izin','sakit'], true) || ($pending && !$a?->jam_masuk && !$a?->jam_pulang);
        if ($scheduled && !$past && $rule && !$a?->jam_masuk && !$a?->jam_pulang && !$recorded) {
            $source = $rule['sumber'];
            $normal = $rule['pulang'];
            $start = $rule['masuk'];
        }
        if (!$excused && !$target && $scheduled && !$past && $rule && !$a?->jam_pulang) {
            if ($a?->jam_masuk) {
                $normal = $rule['pulang'];
                $start = $rule['masuk'];
            } else {
                $normal ??= $rule['pulang'];
                $start ??= $rule['masuk'];
            }
            $late = 0;
            if ($a?->jam_masuk) {
                $startTime = new \DateTimeImmutable($a->jam_masuk->format('Y-m-d').' '.$rule['masuk'], $a->jam_masuk->getTimezone());
                $late = max(0, (int) ceil(($a->jam_masuk->getTimestamp() - $startTime->getTimestamp()) / 60));
            }
            $compensation = $rule['kompensasi'] ? ($a?->jam_masuk ? $late : ($missed ? 60 : 0)) : 0;
            [$h,$m] = explode(':', $normal);
            $minutes = (int) $h * 60 + (int) $m + $compensation;
            $target = sprintf('%02d:%02d', intdiv($minutes,60), $minutes % 60);
            $estimated = true;
        }
        if ($excused) { $target = null; $compensation = 0; $estimated = false; }
        return ['source' => in_array($source, ['umum','hari_khusus','individu','tanggal_khusus'], true) ? $source : 'unknown',
            'label' => self::label($source), 'start' => $start, 'normal' => $normal, 'target' => $target,
            'compensation' => $compensation, 'estimated' => $estimated];
    }
}
