<?php

namespace App\Support;

/** Normalisasi nomor seluler Indonesia: 08, 8, 62, dan +62 menjadi 62... */
final class IndonesianPhone
{
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        if ($digits === '') return null;

        if (str_starts_with($digits, '08')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        /* Harus nomor seluler Indonesia, tidak menganggap nomor asing sama. */
        return preg_match('/^628[0-9]{8,12}$/D', $digits) ? $digits : null;
    }
}
