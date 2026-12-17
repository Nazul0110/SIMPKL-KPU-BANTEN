<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MonitoringAbsensiService
{
    public function ringkasan(string $tanggal): array
    {
        $daily = app(AdminDailyAttendanceService::class)->data($tanggal, 'semua', '');
        $counts = $daily['counts'];
        return [
            'hadir' => $counts['hadir'], 'terlambat' => $counts['terlambat'],
            'lupa' => $counts['lupa'], 'pulang_awal' => $counts['pulang_awal'],
            'belum_pulang' => $counts['belum_pulang'], 'izin_sakit' => $counts['izin_sakit'],
            'tidak_hadir' => $counts['tidak_hadir'], 'jumlah_peserta' => $daily['jumlah'],
            'libur' => $daily['libur'], 'dashboard' => $counts,
        ];
    }

    public static function dashboardCounts(iterable $data, int $jumlahPeserta): array
    {
        $counts = ['tepat_waktu' => 0, 'terlambat' => 0, 'izin_sakit' => 0, 'belum_masuk' => $jumlahPeserta];
        foreach ($data as $a) {
            if (in_array($a->status, ['izin', 'sakit'], true)) {
                $counts['izin_sakit']++;
                $counts['belum_masuk']--;
            } elseif ($a->jam_masuk) {
                $key = $a->menit_terlambat > 0 ? 'terlambat' : 'tepat_waktu';
                $counts[$key]++;
                $counts['belum_masuk']--;
            }
        }
        return $counts;
    }
}
