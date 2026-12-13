<?php

namespace App\Support;

class Money
{
    // Same output as the frontend's formatCurrency(): $1,234.50
    public static function format(float|string|null $amount): string
    {
        $amount = (float) $amount;

        return ($amount < 0 ? '-$' : '$').number_format(abs($amount), 2);
    }
}
