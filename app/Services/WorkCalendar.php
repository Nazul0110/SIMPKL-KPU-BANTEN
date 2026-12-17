<?php
namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class WorkCalendar
{
    public const TABLE = 'hari_kerja_khusus_simpkl';

    public static function working(bool $weekend, bool $holiday, bool $special): bool
    {
        return $special || (!$weekend && !$holiday);
    }

    public static function special(CarbonInterface $date): ?object
    {
        return DB::table(self::TABLE)->where('tanggal', $date->toDateString())->first();
    }

    public static function isWorkday(CarbonInterface $date): bool
    {
        return self::working($date->isWeekend(), DB::table('hari_libur_simpkl')->where('tanggal', $date->toDateString())->exists(), self::special($date) !== null);
    }

    public static function resolveSchedule(array $regular, ?object $special): array
    {
        if (!$special) return $regular;
        return ['buka'=>substr($special->jam_buka ?? '00:00',0,5), 'masuk'=>substr($special->jam_masuk,0,5), 'pulang'=>substr($special->jam_pulang,0,5), 'toleransi'=>(int)$special->toleransi_menit, 'sumber'=>'tanggal_khusus'];
    }
}
