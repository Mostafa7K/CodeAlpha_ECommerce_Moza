<?php

namespace App\Support;

// Flat-rate shipping, free above a threshold. Works in cents to avoid float
// rounding. Values come from config/moza.php.
class Shipping
{
    public static function forSubtotalCents(int $subtotalCents): int
    {
        if ($subtotalCents <= 0) {
            return 0;
        }

        $threshold = (int) round(config('moza.shipping.free_threshold') * 100);

        return $subtotalCents >= $threshold ? 0 : (int) round(config('moza.shipping.flat_rate') * 100);
    }

    public static function freeThresholdCents(): int
    {
        return (int) round(config('moza.shipping.free_threshold') * 100);
    }
}
