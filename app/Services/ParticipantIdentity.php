<?php

namespace App\Services;

use App\Models\PengajuanMagang;
use Illuminate\Validation\ValidationException;

final class ParticipantIdentity
{
    public static function normalize(string $value): string
    {
        return trim($value);
    }

    public static function valid(string $jenis, string $value): bool
    {
        $value = self::normalize($value);
        return match ($jenis) {
            'PKL' => preg_match('/^[0-9]{10}$/D', $value) === 1,
            'Magang' => strlen($value) <= 50 && preg_match('/^[A-Za-z0-9][A-Za-z0-9.\/_-]*$/D', $value) === 1,
            default => false,
        };
    }

    public static function assertFormat(string $jenis, string $value): void
    {
        if (!self::valid($jenis, $value)) {
            throw ValidationException::withMessages(['nis_nim' => $jenis === 'PKL'
                ? 'NISN harus terdiri dari tepat 10 digit angka.'
                : 'NIM harus berisi 1–50 karakter huruf, angka, titik, garis miring, garis bawah atau tanda hubung, tanpa spasi.']);
        }
    }

    public static function conflicts(string $value, ?int $except = null, bool $approval = false): bool
    {
        return PengajuanMagang::query()
            ->whereRaw('TRIM(nis_nim) = ?', [self::normalize($value)])
            ->when($except !== null, fn ($q) => $q->where('id', '<>', $except))
            ->where(function ($q) use ($approval) {
                $q->whereIn('status', $approval ? ['diterima'] : ['menunggu', 'revisi', 'diterima'])
                    ->orWhereHas('user');
            })->exists();
    }

    public static function assertAvailable(string $value, ?int $except = null): void
    {
        if (self::conflicts($value, $except)) {
            throw ValidationException::withMessages(['nis_nim' => 'Nomor induk ini tidak dapat digunakan untuk pengajuan baru. Jika pernah mendaftar, gunakan akun atau tautan revisi sebelumnya, atau hubungi administrator.']);
        }
    }

    public static function assertLockResult(mixed $result): void
    {
        if ($result === 'approval_busy') {
            throw ValidationException::withMessages(['nis_nim' => 'Pendaftaran lain sedang diproses. Silakan coba kembali.']);
        }
    }
}
