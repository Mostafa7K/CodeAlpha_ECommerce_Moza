<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\Shipping;
use Tests\TestCase;

class ShippingAndMoneyTest extends TestCase
{
    public function test_shipping_is_flat_below_threshold_and_free_from_it(): void
    {
        config(['moza.shipping.flat_rate' => 5.99, 'moza.shipping.free_threshold' => 50]);

        $this->assertSame(0, Shipping::forSubtotalCents(0));
        $this->assertSame(599, Shipping::forSubtotalCents(4999));
        $this->assertSame(0, Shipping::forSubtotalCents(5000));
        $this->assertSame(0, Shipping::forSubtotalCents(12345));
    }

    public function test_money_matches_the_frontend_currency_format(): void
    {
        $this->assertSame('$24.99', Money::format('24.99'));
        $this->assertSame('$1,234.50', Money::format(1234.5));
        $this->assertSame('$0.00', Money::format(null));
    }
}
