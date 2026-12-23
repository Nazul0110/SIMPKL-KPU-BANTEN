<?php

namespace App\Services;

final class SimpklPortalUrl
{
    private const KPU_HOST = 'simpkl.kpuprovbanten.id';

    public static function valid(string $value): bool
    {
        $value = trim($value);
        if (!filter_var($value, FILTER_VALIDATE_URL) || strlen($value) > 255 || str_contains($value, '\\')) return false;
        $parts = parse_url($value);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https') return false;
        foreach (['user', 'pass', 'query', 'fragment'] as $key) {
            if (isset($parts[$key])) return false;
        }
        $host = strtolower($parts['host'] ?? '');
        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && str_contains($host, '.') && !str_ends_with($host, '.')
            && !preg_match('/^[\d.]+$/D', $host) && !filter_var($host, FILTER_VALIDATE_IP)
            && !preg_match('/(?:^|\.)(localhost|local|test|invalid|example|internal|lan|home\.arpa)$/D', $host)
            && !preg_match('~(?:^|/)\.{1,2}(?:/|$)|%2f|%5c|%2e~i', $parts['path'] ?? '');
    }

    private static function privateNetwork(string $value): bool
    {
        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        return $host === 'ts.net' || str_ends_with($host, '.ts.net');
    }

    public static function base(?string $configured, ?string $appUrl = null): ?string
    {
        $app = trim((string) ($appUrl ?? config('app.url')));
        $saved = trim((string) $configured);
        if (self::valid($app) && !self::privateNetwork($app)) {
            return rtrim($app, '/');
        }
        if (app()->bound('request') && request()->getHost() === self::KPU_HOST) {
            return 'https://'.self::KPU_HOST;
        }
        if (self::valid($saved) && !self::privateNetwork($saved)) {
            return rtrim($saved, '/');
        }

        if (config('app.env') === 'local' && self::localContext()) {
            foreach ([$saved, $app] as $candidate) {
                if (self::valid($candidate)) return rtrim($candidate, '/');
            }
        }
        return null;
    }

    private static function localContext(): bool
    {
        if (app()->runningInConsole()) return true;
        $host = request()->getHost();
        return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($host, '.ts.net');
    }

    public static function activation(string $base, string $token): string
    {
        if (!self::valid($base) || !preg_match('/^[A-Za-z0-9]{64}$/D', $token)) {
            throw new \InvalidArgumentException('Tautan aktivasi tidak valid.');
        }
        return rtrim($base, '/').'/aktivasi/'.$token;
    }

    public static function activationForAdmin(?string $configured, string $token): ?string
    {
        if (!preg_match('/^[A-Za-z0-9]{64}$/D', $token)) return null;
        $base = self::base($configured);
        if ($base) return self::activation($base, $token);
        if (config('app.env') !== 'local') return null;
        $origin = request()->getSchemeAndHttpHost();
        if (!preg_match('~^https?://(?:127\.0\.0\.1|localhost|\[::1\])(?::[0-9]{1,5})?$~D', $origin)) return null;
        return $origin.route('aktivasi.form', ['token' => $token], false);
    }
}
