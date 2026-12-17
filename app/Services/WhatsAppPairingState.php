<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class WhatsAppPairingState
{
    public const KEY = 'simpkl-wa-pair-v838';
    public const LIFETIME = 180;

    public static function read($cache = null, ?int $now = null): ?array
    {
        $pending = ($cache ?? Cache::store('file'))->get(self::KEY);
        if (!is_array($pending)) return null;
        $now ??= time();
        $created = (int)($pending['created_at'] ?? $pending['started_at'] ?? 0);
        if ($created <= 0 || $created > $now || $now - $created >= self::LIFETIME) return null;
        foreach (['owner','session','attempt_id'] as $field) {
            if (!is_string($pending[$field] ?? null) || $pending[$field] === '') return null;
        }
        if (!is_string($pending['number']??null) || (($pending['method']??'')==='code' && $pending['number']==='')) return null;
        if (self::cancelled($cache ?? Cache::store('file'),$pending['owner'],$pending['attempt_id'])) return null;
        $pending['created_at'] = $created;
        return $pending;
    }

    public static function token(?array $pending): ?string
    {
        if ($pending === null) return null;
        return hash('sha256', json_encode([$pending['owner'], $pending['session'], $pending['number'], $pending['created_at'], $pending['attempt_id'] ?? 'legacy'], JSON_THROW_ON_ERROR));
    }

    private static function cancelKey(string $owner,string $attempt): string {return self::KEY.'-cancel-'.hash('sha256',$owner.'|'.$attempt);}
    public static function cancelled($cache,string $owner,string $attempt): bool {return (bool)$cache->get(self::cancelKey($owner,$attempt));}
    public static function cancel($cache,string $owner,string $attempt): void {$cache->put(self::cancelKey($owner,$attempt),true,self::LIFETIME+90);}
    public static function persist($cache, array $pending): void
    {
        if (self::cancelled($cache,$pending['owner'],$pending['attempt_id'])) return;
        $pending['created_at'] ??= time();
        $remaining = $pending['created_at'] + self::LIFETIME - time();
        if ($remaining > 0) $cache->put(self::KEY, $pending, $remaining);
        else $cache->forget(self::KEY);
    }
}
