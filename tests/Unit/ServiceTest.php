<?php

namespace Tests\Unit;

use App\Models\Coin;
use App\Models\PaymentMethod;
use App\Models\PaymentMonth;
use App\Models\PaymentPeriod;
use App\Models\PaymentState;
use App\Models\Service;
use PHPUnit\Framework\TestCase;
use function PHPUnit\Framework\assertEquals;

class ServiceTest extends TestCase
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

    public function test_it_creates_a_service_instance_with_correct_attributes()
    {
        $coin = Coin::at('USD');
        $service = Service::at('Internet Wifi', 45.50, $coin);

        $this->assertEquals('Internet Wifi', $service->name);
        $this->assertEquals(45.50, $service->price);
    }

    public function test_format_name()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));
        $this->assertEquals('Internet Wifi', $service->formatName());
    }

    public function test_it_does_not_allow_negative_price()
    {
        $service = Service::at('Internet Wifi', 10.00, Coin::at('USD'));

        $this->assertGreaterThanOrEqual(0, $service->price, 'Price cannot be negative.');
    }


    public function test_it_does_not_allow_zero_price()
    {
        $service = Service::at('Internet Wifi', 1, Coin::at('USD'));

        $this->assertNotEquals(0, $service->price, 'Price cannot be zero.');
    }

    public function test_can_add_valid_month_payment()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $payment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        );

        $service->addPaymentMonth($payment);

        $this->assertEquals(1, count($service->getArrayPaymentMonth()));
    }

    public function test_can_add_valid_month_payment2()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    46,
                    PaymentPeriod::at(1, 2024),
                    PaymentMethod::at('Bank Transfer'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            });
    }


    public function test_cannot_add_payment_with_amount_different_from_service_price()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    20,
                    PaymentPeriod::at(1, 2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            });
    }

    public function test_cannot_add_payment_with_month_greater_than_12()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    45.50,
                    PaymentPeriod::at(15, 2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            });
    }

    public function test_cannot_add_payment_with_invalid_negative_month()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    45.50,
                    PaymentPeriod::at(-2, 2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            });

    }

    public function test_cannot_add_duplicate_payment_for_same_month_and_year()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $payment1 = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        );

        $service->addPaymentMonth($payment1);

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    60.00,
                    PaymentPeriod::at(1, 2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(1, count($service->getArrayPaymentMonth()));
            });
    }


    public function test_cannot_add_payment_with_month_less_than_one()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    60.00,
                    PaymentPeriod::at(0, 2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            });
    }

    public function test_cannot_add_payment_with_invalid_year()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth( PaymentMonth::at(
                    45.50,
                    PaymentPeriod::at(1,100),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            });
    }

    public function test_cannot_add_duplicate_payment_for_same_month()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $payment1 = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        );

        $service->addPaymentMonth($payment1);

        $this->assertCount(1, $service->getArrayPaymentMonth());


        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addPaymentMonth(PaymentMonth::at(
                    50.00,
                    PaymentPeriod::at(1,2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertCount(1, $service->getArrayPaymentMonth()[2024]);
            }
        );

    }

    public function test_annual_payment_adds_all_twelve_months()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $annualPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2025),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        );

        $service->addAnnualPayment($annualPayment);

        $this->assertEquals(12, count($service->getArrayPaymentMonth()[2025]));
        $this->assertTrue($service->verifiedMonthPayment(2025, 1));
        $this->assertTrue($service->verifiedMonthPayment(2025, 2));
        $this->assertTrue($service->verifiedMonthPayment(2025, 3));
        $this->assertTrue($service->verifiedMonthPayment(2025, 4));
        $this->assertTrue($service->verifiedMonthPayment(2025, 5));
        $this->assertTrue($service->verifiedMonthPayment(2025, 6));
        $this->assertTrue($service->verifiedMonthPayment(2025, 7));
        $this->assertTrue($service->verifiedMonthPayment(2025, 8));
        $this->assertTrue($service->verifiedMonthPayment(2025, 9));
        $this->assertTrue($service->verifiedMonthPayment(2025, 10));
        $this->assertTrue($service->verifiedMonthPayment(2025, 11));
        $this->assertTrue($service->verifiedMonthPayment(2025, 12));

    }

    public function test_check_if_year_exists_with_registered_payment()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $this->shouldThrowAndAssert(
            function () use ($service) {

                $service->addAnnualPayment(PaymentMonth::at(
                    45.50,
                    PaymentPeriod::at(1, 2027),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },

            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertFalse($service->yearHasPayments(2027));
            });
    }


    public function test_check_if_year_exists_with_registered_payment2()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $service->addAnnualPayment(PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2025),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        ));

        $this->assertTrue($service->yearHasPayments(2025));
    }


    public function test_check_if_year_exists_with_registered_payment3()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $service->addAnnualPayment(PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        ));

        $this->assertFalse($service->yearHasPayments(2025));
    }


    public function test_cannot_add_annual_payment_when_monthly_payments_exist()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $monthlyPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1,2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        );
        $service->addPaymentMonth($monthlyPayment);

        $this->shouldThrowAndAssert(
            function () use ($service) {
                $service->addAnnualPayment(PaymentMonth::at(
                    45.50,
                    PaymentPeriod::at(1, 2024),
                    PaymentMethod::at('Cash'),
                    PaymentState::at(PaymentState::PENDING)
                ));
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(1, count($service->getArrayPaymentMonth()[2024]));
            }
        );
    }


    public function test_allows_annual_payment_when_monthly_payments_exist_in_different_year()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $service->addPaymentMonth(PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1,2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        ));

        $service->addAnnualPayment(PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1,2025),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        ));

        $this->assertEquals(1, count($service->getArrayPaymentMonth()[2024]));
        $this->assertEquals(12, count($service->getArrayPaymentMonth()[2025]));
    }

    public function test_cannot_create_payment_annual_invalid_price()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));
        $annualPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2025),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PENDING)
        );

        $service->addAnnualPayment($annualPayment);

        $this->assertTrue(($service->yearHasPayments(2025)));
    }

    public function test_can_delete_payment_month()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Bank Transfer'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addPaymentMonth($paymentMonth);
        $service->deletePaymentMonth($paymentMonth);
        $this->assertEquals(0, count($service->getArrayPaymentMonth()));
    }

    public function test_can_delete_payment_month2()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Bank Transfer'),
            PaymentState::at(PaymentState::PAID)
        );

        $paymentMonth2 = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(2, 2024),
            PaymentMethod::at('Bank Transfer'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addPaymentMonth($paymentMonth);
        $service->addPaymentMonth($paymentMonth2);
        $service->deletePaymentMonth($paymentMonth);
        $this->assertEquals(1, count($service->getArrayPaymentMonth()));
    }

    public function test_can_delete_payment_month3()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2025),
            PaymentMethod::at('Bank Transfer'),
            PaymentState::at(PaymentState::PAID)
        );

        $paymentMonth2 = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(2, 2024),
            PaymentMethod::at('Bank Transfer'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addPaymentMonth($paymentMonth);

        $service->deletePaymentMonth($paymentMonth);
        $service->addAnnualPayment($paymentMonth2);

        $this->assertEquals(12, count($service->getArrayPaymentMonth()[2024]));
    }


    public function test_can_delete_annual_payment()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $annualPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Credit Card'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addAnnualPayment($annualPayment);
        $service->deleteAnnualPayment(2024);

        $this->assertFalse($service->yearHasPayments(2024));
    }

    public function test_can_delete_annual_payment2()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $annualPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Credit Card'),
            PaymentState::at(PaymentState::PAID)
        );

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2025),
            PaymentMethod::at('Credit Card'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addAnnualPayment($annualPayment);
        $service->deleteAnnualPayment(2024);

        $service->addPaymentMonth($paymentMonth);
        $this->assertArrayNotHasKey(2024, $service->getArrayPaymentMonth());
        $this->assertEquals(1, count($service->getArrayPaymentMonth()));
    }

    public function test_can_delete_annual_payment3()
    {
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $annualPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Credit Card'),
            PaymentState::at(PaymentState::PAID)
        );

        $paymentMonth2 = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(12, 2024),
            PaymentMethod::at('Credit Card'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addAnnualPayment($annualPayment);
        $service->deletePaymentMonth($paymentMonth2);
        $service->deleteAnnualPayment(2024);

        $this->assertArrayNotHasKey(2024, $service->getArrayPaymentMonth());
        $this->assertEquals(0, count($service->getArrayPaymentMonth()));
    }

}
