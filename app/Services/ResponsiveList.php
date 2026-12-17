<?php

namespace App\Services;

use Illuminate\Http\Request;

final class ResponsiveList
{
    public static function mobile(Request $request): bool
    {
        $mode = $request->query('per_halaman');
        if ($mode === '5') return true;
        if ($mode === 'desktop') return false;
        return $request->header('Sec-CH-UA-Mobile') === '?1'
            || preg_match('/Android|iPhone|iPod|iPad|Mobile/i', (string) $request->userAgent()) === 1;
    }

    public static function size(Request $request, int $desktop, int $mobile = 5): int
    {
        return self::mobile($request) ? $mobile : $desktop;
    }

    public static function query(Request $request): array
    {
        return ['per_halaman' => self::mobile($request) ? '5' : 'desktop'];
    }
}
