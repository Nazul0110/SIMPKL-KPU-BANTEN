<?php

namespace App\Services;

final class AdminSecurityChallenge
{
    public const SESSION_KEY = 'simpkl.admin_security_challenge';
    public const TTL = 600;
    public const MAX_ATTEMPTS = 5;

    public static function fingerprint($user): string
    {
        return hash('sha256', json_encode([(string) $user->id, (string) $user->email, (string) $user->password, (string) $user->remember_token], JSON_THROW_ON_ERROR));
    }

    public static function code(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function digest(string $nonce, string $slot, string $code, string $key): string
    {
        return hash_hmac('sha256', $nonce.'|'.$slot.'|'.$code, $key);
    }

    public static function create($user, string $operation, ?string $email, string $oldCode, ?string $newCode, string $key, int $now): array
    {
        $nonce = bin2hex(random_bytes(24));
        return [
            'user_id' => (string) $user->id,
            'fingerprint' => self::fingerprint($user),
            'operation' => $operation,
            'email' => $email,
            'nonce' => $nonce,
            'old_hash' => self::digest($nonce, 'old', $oldCode, $key),
            'new_hash' => $newCode === null ? null : self::digest($nonce, 'new', $newCode, $key),
            'expires' => $now + self::TTL,
            'attempts' => 0,
        ];
    }

    public static function usable(?array $state, $user, int $now): bool
    {
        return $state !== null && (string) $user->id === $state['user_id']
            && hash_equals($state['fingerprint'], self::fingerprint($user))
            && $now < $state['expires'] && $state['attempts'] < self::MAX_ATTEMPTS;
    }

    public static function matches(array $state, mixed $old, mixed $new, string $key): bool
    {
        if (!is_string($old) || !preg_match('/^[0-9]{6}$/D', $old)) return false;
        $oldOk = hash_equals($state['old_hash'], self::digest($state['nonce'], 'old', $old, $key));
        if ($state['operation'] === 'password') return $oldOk;
        if ($state['operation'] !== 'email' || !is_string($new) || !preg_match('/^[0-9]{6}$/D', $new)) return false;
        $newOk = hash_equals($state['new_hash'], self::digest($state['nonce'], 'new', $new, $key));
        return $oldOk && $newOk;
    }
}
