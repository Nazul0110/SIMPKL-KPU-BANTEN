<?php

namespace App\Services;

final class AdminReportPresentation
{
    public static function monthly(array $rows): array
    {
        $months = [];
        foreach ($rows as $row) {
            if (!$row['hari_kerja']) continue;
            $date = $row['tanggal'];
            $key = $date->format('Y-m');
            if (!isset($months[$key])) {
                $months[$key] = ['label'=>$date->locale('id')->translatedFormat('F Y'), 'hari_kerja'=>0, 'hari_dinilai'=>0, 'hadir'=>0, 'izin'=>0, 'sakit'=>0, 'alpa'=>0];
            }
            $months[$key]['hari_kerja']++;
            if ($row['dinilai']) {
                $months[$key]['hari_dinilai']++;
                if (in_array($row['key'], ['hadir','izin','sakit','alpa'], true)) $months[$key][$row['key']]++;
            }
        }
        return $months;
    }

    public static function percent(int $hadir, int $dinilai): string
    {
        return $dinilai > 0 ? number_format($hadir / $dinilai * 100, 1, ',', '.').'%' : '—';
    }
}
