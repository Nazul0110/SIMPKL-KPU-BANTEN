<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Carbon;

final class ActivityWeek
{
    public static function monday(DateTimeInterface $date): DateTimeImmutable
    {
        $day = DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        return $day->modify('-'.((int) $day->format('N') - 1).' days');
    }

    public static function cutoff(DateTimeInterface $now, callable $isWorkday): DateTimeImmutable
    {
        $today = DateTimeImmutable::createFromInterface($now)->setTime(0, 0);
        $monday = self::monday($today);
        $lastWorkday = null;
        for ($i = 0; $i < 7; $i++) {
            $day = $monday->modify('+'.$i.' days');
            if ($isWorkday($day)) $lastWorkday = $day;
        }
        return $lastWorkday && $today > $lastWorkday ? $lastWorkday->modify('+1 day') : $monday;
    }

    public static function currentCutoff(): string
    {
        return self::cutoff(now(), fn (DateTimeInterface $day) => WorkCalendar::isWorkday(Carbon::instance($day)))->format('Y-m-d H:i:s');
    }

    public static function pending($query, string $prefix = '')
    {
        return $query->where(function ($q) use ($prefix) {
            $q->whereIn($prefix.'status', ['menunggu', 'diproses'])
                ->orWhere(function ($q) use ($prefix) {
                    $q->where($prefix.'status', 'terkirim_ke_api')->where($prefix.'waha_ack', 0);
                });
        });
    }

    public static function partition($query, bool $archive, string $cutoff, string $prefix = '')
    {
        if ($archive) {
            return $query->where($prefix.'created_at', '<', $cutoff)
                ->whereNotIn($prefix.'status', ['menunggu', 'diproses'])
                ->where(function ($q) use ($prefix) {
                    $q->where($prefix.'status', '!=', 'terkirim_ke_api')
                        ->orWhereNull($prefix.'waha_ack')->orWhere($prefix.'waha_ack', '!=', 0);
                });
        }
        return $query->where(function ($q) use ($cutoff, $prefix) {
            $q->where($prefix.'created_at', '>=', $cutoff)
                ->orWhere(fn ($pending) => self::pending($pending, $prefix));
        });
    }
}
