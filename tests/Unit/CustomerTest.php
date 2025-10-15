<?php

namespace Tests\Unit;

use App\Models\Coin;
use App\Models\Country;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\PaymentMonth;
use App\Models\PaymentPeriod;
use App\Models\PaymentState;
use App\Models\Service;
use PHPUnit\Framework\TestCase;

class CustomerTest extends TestCase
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

    public function test_add_service()
    {
        $customer = Customer::at('Javier Lopez', '+1 1234567890', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));

        $customer->addService($service);

        $this->assertEquals(1, count($customer->getArrayService()));

    }

    public function test_cannot_add_duplicate_service()
    {
        $customer = Customer::at('Luis Lopez', '912386321', "2025-04-01");
        $service = Service::at('Internet', 45.50, Coin::at('BS'));

        $customer->addService($service);

        $this->shouldThrowAndAssert(
            function () use ($customer) {
                $customer->addService(Service::at('Internet', 45.50, Coin::at('BS')) );
            },
            \RuntimeException::class,
            function ($exception) use ($customer) {
                $this->assertEquals(1, count($customer->getArrayService()));
            }
        );

    }


    public function test_add_service_different()
    {
        $customer = Customer::at('Javier Lopez', '+598 91234321', "2025-04-01");

        $service1 = Service::at('Internet', 45.50, Coin::at('BS'));
        $service2 = Service::at('Internet Wifi', 45.50, Coin::at('BS'));

        $customer->addService($service1);

        $customer->addService($service2);

        $this->assertEquals(2, count($customer->getArrayService()));

    }

    public function test_can_delete_payment_month()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);
        $customer->addMonthlyPayment($service, $paymentMonth);
        $customer->deletePaymentMonth($service, $paymentMonth);

        $this->assertEquals(0, count($customer->getPayments()));
    }

    public function test_can_delete_payment_mont2()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");

        $service1 = Service::at('Internet Wifi', 45.50, Coin::at('BS'));
        $service2 = Service::at('Cable TV', 60.50, Coin::at('BS'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service1);
        $customer->addService($service2);
        $customer->addMonthlyPayment($service1, $paymentMonth);

        $this->shouldThrowAndAssert(
            function () use ($customer, $service2, $paymentMonth) {
                $customer->deletePaymentMonth($service2, $paymentMonth);
            },
            \RuntimeException::class,
            function ($exception) use ($customer, $service1, $service2) {
                $this->assertEquals(1, count($customer->getPayments()));
            }
        );
    }


    public function test_cannot_delete_payment_month_if_service_not_assigned_to_customer()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));
        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $service->addPaymentMonth($paymentMonth);

        $this->shouldThrowAndAssert(
            function() use ($customer, $service, $paymentMonth) {
                $customer->deletePaymentMonth($service, $paymentMonth);
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(1, count($service->getArrayPaymentMonth()));
            }
        );
    }


    public function test_cannot_delete_payment_month_if_not_found_in_service()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));
        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);

        $this->shouldThrowAndAssert(
            function() use ($customer, $service, $paymentMonth) {
                $customer->deletePaymentMonth($service, $paymentMonth);
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            }
        );
    }

    public function test_can_delete_annual_payment()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");

        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));

        $monthlyPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);

        $customer->addAnnualFee($service, $monthlyPayment);
        $customer->deleteAnnualPayment($service, $monthlyPayment);

        $this->assertEquals(1, count($customer->getPayments()));
    }

    public function test_customer_cannot_delete_annual_payment_if_a_month_is_not_paid2()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));

        $monthlyPayment = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $this->shouldThrowAndAssert(
            function () use ($customer, $service, $monthlyPayment) {
                $customer->addAnnualFee($service, $monthlyPayment);
            },
            \RuntimeException::class,
            function ($exception) use ($service) {
                $this->assertEquals(0, count($service->getArrayPaymentMonth()));
            }
        );
    }


    public function test_delete_annual_payment_if_no_month()
    {
        $customer = Customer::at('Juan Perez', '65123321', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('BS'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);
        $customer->addAnnualFee($service, $paymentMonth);

        $customer->deleteAnnualPayment($service, $paymentMonth);

        $this->assertEquals(1, count($customer->getPayments()));

    }

    public function test_multiple_customers_can_pay_monthly_for_same_service()
    {
        $service = Service::at('Programador', 2100, Coin::at('BS'));

        $customer1 = Customer::at('Luis Lopez', '+591 65123321', "2024-09-15");
        $customer2 = Customer::at('Ana Garcia', '+591 65321123', "2024-09-15");

        $payment1 = PaymentMonth::at(
            2100,
            PaymentPeriod::at(9, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $payment2 = PaymentMonth::at(
            2100,
            PaymentPeriod::at(9, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer1->addService($service);
        $customer2->addService($service);

        $customer1->addMonthlyPayment($service, $payment1);
        $customer2->addMonthlyPayment($service, $payment2);

        $this->assertEquals(1, count($customer1->getPayments($service)));
        $this->assertEquals(1, count($customer2->getPayments($service)));

    }

    public function test_customer_cannot_pay_twice_in_same_month_for_same_service()
    {
        $service = Service::at('Programador', 2100, Coin::at('BS'));

        $customer = Customer::at('Luis Lopez', '+591 65123321', "2024-09-15");

        $payment1 = PaymentMonth::at(
            2100,
            PaymentPeriod::at(9, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $payment2 = PaymentMonth::at(
            2100,
            PaymentPeriod::at(9, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);
        $customer->addMonthlyPayment($service, $payment1);

        $this->shouldThrowAndAssert(
            function () use ($customer, $service, $payment2) {
                $customer->addMonthlyPayment($service, $payment2);
            },
            \RuntimeException::class,
            function ($exception) use ($customer, $service) {
                $this->assertEquals(1, count($customer->getPayments($service)));
            }
        );
    }


    public function test_multiple_customers_can_pay_annual_for_same_service()
    {
        $service = Service::at('Programador', 2100, Coin::at('BS'));

        $customer1 = Customer::at('Luis Lopez', '+591 65123321', "2024-09-15");
        $customer2 = Customer::at('Ana Garcia', '+591 65321123', "2024-09-15");

        $payment1 = PaymentMonth::at(
            2100,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $payment2 = PaymentMonth::at(
            2100,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer1->addService($service);
        $customer2->addService($service);

        $customer1->addAnnualFee($service, $payment1);
        $customer2->addAnnualFee($service, $payment2);

        $this->assertEquals(12, count($customer1->getPayments()[2024]));
        $this->assertEquals(12, count($customer2->getPayments()[2024]));
    }

}
