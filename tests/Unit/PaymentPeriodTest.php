<?php

namespace Tests\Unit;

use App\Models\PaymentPeriod;
use PHPUnit\Framework\TestCase;

class PaymentPeriodTest extends TestCase
{
    public function test_add_payment_period()
    {
        $paymentPeriod = PaymentPeriod::at(15, 2025);
        $this->assertEquals(1, $paymentPeriod->month);
        $this->assertEquals(2025, $paymentPeriod->year);
    }
}
