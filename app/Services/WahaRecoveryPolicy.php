<?php
namespace App\Services;
final class WahaRecoveryPolicy
{
    public static function action(string $state, int $age, array $attempts, int $now): ?string
    {
        $recent=array_values(array_filter($attempts,fn($t)=>is_int($t)&&$t>$now-1800));
        if(count($recent)>=2 || ($recent && max($recent)>$now-300)) return null;
        return match($state) {
            'STOPPED' => 'start',
            'FAILED' => $age>=60 ? 'restart' : null,
            'STARTING' => $age>=300 ? 'restart' : null,
            default => null,
        };
    }
}
