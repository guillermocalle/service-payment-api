<?php

namespace Tests\Unit;

use App\Models\PaymentMethod;
use Tests\TestCase;
//use PHPUnit\Framework\TestCase;

class PaymentMethodTest extends TestCase
{

    public function shouldThrowAndAssert($should, $exceptionType, $assertions)
    {
        try {
            $should->__invoke();
            $this->fail();
        } catch (\Exception $exception) {
            $this->assertEquals($exceptionType, get_class($exception));
            $assertions->__invoke($exception);
        }
    }

    public function test_get_method_name()
    {
        $paymentMethod = PaymentMethod::at('Cash');
        $this->assertEquals('Cash', $paymentMethod->method_name);
    }

    public function test_set_method_name()
    {
        $paymentMethod = PaymentMethod::at('Cash');
        $paymentMethod->method_name = 'Bank Transfer';
        $this->assertEquals('Bank Transfer', $paymentMethod->method_name);
    }

    public function test_set_method_name2()
    {
        $this->shouldThrowAndAssert(
            function () { PaymentMethod::at(''); },
            \RuntimeException::class,
            function ($exception) {

            });
    }

}
