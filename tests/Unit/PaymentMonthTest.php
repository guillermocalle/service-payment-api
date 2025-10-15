<?php

namespace Tests\Unit;

use App\Models\PaymentMethod;
use App\Models\PaymentMonth;
use App\Models\PaymentPeriod;
use App\Models\PaymentState;
use Exception;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PaymentMonthTest extends TestCase
{
    public function shouldThrowAndAssert($should,$exceptionType,$assertions){
        try {
            $should->__invoke();
            $this->fail();
        } catch (Exception $exception) {
            $this->assertEquals($exceptionType,  get_class($exception));
            $assertions->__invoke($exception);
        }
    }

    public function test_payment_month_attibutes()
    {
        $this->shouldThrowAndAssert(
            function () { PaymentMonth::at(-5, PaymentPeriod::at(10, 2023), PaymentMethod::at('Cash'), PaymentState::at('Pending')); },
            RuntimeException::class,
            function ($exception) {
                $this->assertEquals($exception->getMessage(),'error');
            });
    }

    public function test_payment_month_attibutes1()
    {
        $this->shouldThrowAndAssert(
            function () { PaymentMonth::at(-5, PaymentPeriod::at(1, 2025), PaymentMethod::at('Cash'), PaymentState::at(PaymentState::PENDING)); },
            \RuntimeException::class,
            function ($exception) {
                $this->assertEquals($exception->getMessage(),'error');
            });
    }

}
