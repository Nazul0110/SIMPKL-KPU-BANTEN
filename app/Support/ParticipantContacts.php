<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class ParticipantContacts
{
    public static function normalize(?string $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\+?[0-9][0-9 .()-]*$/D', trim($value))) return null;
        return IndonesianPhone::normalize($value);
    }

    public static function validatePair(string $primary, ?string $alternative): array
    {
        $main = self::normalize($primary);
        $alt = trim((string) $alternative) === '' ? null : self::normalize($alternative);
        if (!$main) throw ValidationException::withMessages(['whatsapp'=>'Nomor WhatsApp utama tidak valid.']);
        if (trim((string) $alternative) !== '' && !$alt) throw ValidationException::withMessages(['whatsapp_alternatif'=>'Nomor WhatsApp alternatif tidak valid.']);
        if ($alt !== null && $alt === $main) throw ValidationException::withMessages(['whatsapp_alternatif'=>'Nomor alternatif harus berbeda dari nomor utama.']);
        return ['whatsapp'=>$main,'whatsapp_alternatif'=>$alt];
    }

    public static function version(?string $primary, ?string $alternative): string
    {
        return hash('sha256', json_encode([$primary,$alternative], JSON_THROW_ON_ERROR));
    }

    public static function masked(?string $value): string
    {
        $number = self::normalize($value);
        return $number ? '••••'.substr($number,-4) : '—';
    }
}
