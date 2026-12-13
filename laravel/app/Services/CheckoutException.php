<?php

namespace App\Services;

use RuntimeException;

class CheckoutException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 409)
    {
        parent::__construct($message);
    }
}
