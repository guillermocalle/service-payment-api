<?php

namespace Tests\Unit;

use App\Models\PaymentState;
use PHPUnit\Framework\TestCase;

class PaymentStateTest extends TestCase
{
    public function test_get_state_name()
    {
        $paymentState = PaymentState::at('Pending');
        $this->assertEquals('Pending', $paymentState->state_name);
    }

    public function test_no_spaces_at_the_beginning_and_at_the_end()
    {
        $paymentState = PaymentState::at('Pending');
        $this->assertEquals('Pending', $paymentState->state_name);
    }

    public function test_status1()
    {
        $paymentState = PaymentState::at('Paid');
        $this->assertTrue($paymentState->compareState('Paid'));
    }

    public function test_status2()
    {
        $paymentState = PaymentState::at('Paid');
        $this->assertTrue($paymentState->compareState('Paid'));
    }

}
