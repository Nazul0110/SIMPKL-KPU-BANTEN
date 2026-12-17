<?php
namespace App\Services;

final class SimpklPortalUrl
{
    public static function valid(string $value): bool
    {
        $value=trim($value);
        if (!filter_var($value,FILTER_VALIDATE_URL) || strlen($value)>255) return false;
        $p=parse_url($value);
        if (!$p || strtolower($p['scheme']??'')!=='https' || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment'])) return false;
        $host=strtolower($p['host']??'');
        return str_contains($host,'.') && !filter_var($host,FILTER_VALIDATE_IP) && !preg_match('/(?:^|\.)(localhost|local|test|invalid|example|internal|lan)$/D',$host) && !str_ends_with($host,'.localhost');
    }
    public static function base(?string $configured, ?string $appUrl=null): ?string
    {
        $configured=trim((string)$configured);
        $value=$configured!=='' ? $configured : trim((string)($appUrl ?? config('app.url')));
        return self::valid($value)?rtrim($value,'/'):null;
    }
    public static function activation(string $base,string $token): string
    {
        if (!self::valid($base) || !preg_match('/^[A-Za-z0-9]{64}$/D',$token)) throw new \InvalidArgumentException('Tautan aktivasi tidak valid.');
        return rtrim($base,'/').'/aktivasi/'.$token;
    }
}
