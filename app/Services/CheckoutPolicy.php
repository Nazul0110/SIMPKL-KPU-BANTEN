<?php

namespace App\Services;

use DateTimeInterface;

final class CheckoutPolicy
{
    public static function isOpen(DateTimeInterface $now, ?DateTimeInterface $opening): bool
    {
        return $opening !== null && $now->format('Y-m-d') === $opening->format('Y-m-d')
            && $now->getTimestamp() >= $opening->getTimestamp();
    }

    public static function remainingMinutes(DateTimeInterface $now, DateTimeInterface $target): int
    {
        return max(0, (int) ceil(($target->getTimestamp() - $now->getTimestamp()) / 60));
    }
}
