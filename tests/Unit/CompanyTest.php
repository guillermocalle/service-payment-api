<?php

namespace Tests\Unit;

use App\Models\Coin;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\PaymentMonth;
use App\Models\PaymentPeriod;
use App\Models\PaymentState;
use App\Models\Service;
use PHPUnit\Framework\TestCase;

class CompanyTest extends TestCase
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

    public function test_cannot_add_the_same_customer()
    {
        $company = Company::at('MyCompany', '+1 1234567890', 'Av. El Sol #45');

        $customer = Customer::at('Luis Lopez', '+59165432319', "2025-04-01");

        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));
        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);
        $customer->addMonthlyPayment($service, $paymentMonth);

        $company->addCustomer($customer);

        $this->shouldThrowAndAssert(
            function () use ($company, $customer, $service, $paymentMonth) {
                $duplicateCustomer = Customer::at('Luis Lopez', '+59165432319', "2025-04-01");

                $duplicateCustomer->addService($service);
                $duplicateCustomer->addMonthlyPayment($service, $paymentMonth);

                $company->addCustomer($duplicateCustomer);
            },
            \RuntimeException::class,
            function ($exception) use ($company) {
                $this->assertEquals(1, count($company->getArrayCustomer()));
            }
        );
    }


    public function test_customer_can_be_in_multiple_companies()
    {
        $company1 = Company::at('Tech Corp', '1234567890', '123 Tech Street');
        $company2 = Company::at('Biz Inc.', '0987654321', '456 Business Avenue');

        $customer = Customer::at('Luis Lopez', '+59165432319', "2025-04-01");

        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));
        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);
        $customer->addMonthlyPayment($service, $paymentMonth);

        $company1->addCustomer($customer);
        $company2->addCustomer($customer);

        $this->assertEquals(1, count($company1->getArrayCustomer()));
        $this->assertEquals(1, count($company2->getArrayCustomer()));
    }


    public function test_delete_customer_with_payments()
    {
        $company = Company::at('MyCompany', '+1 1234567890','Av. El Sol #45');
        $customer = Customer::at('Luis Lopez', '+59165432319', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);

        $customer->addMonthlyPayment($service, $paymentMonth);

        $company->addCustomer($customer);

        $company->deleteCustomer($customer);

        $this->assertEquals(0, count($company->getArrayCustomer()));
    }


    public function test_delete_customer_with_payments2()
    {
        $company = Company::at('MyCompany', '+1 1234567890','Av. El Sol #45');
        $customer = Customer::at('Luis Lopez', '+59165432319', "2025-04-01");
        $service = Service::at('Internet Wifi', 45.50, Coin::at('USD'));

        $paymentMonth = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2024),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $paymentMonth2 = PaymentMonth::at(
            45.50,
            PaymentPeriod::at(1, 2025),
            PaymentMethod::at('Cash'),
            PaymentState::at(PaymentState::PAID)
        );

        $customer->addService($service);

        $customer->addMonthlyPayment($service, $paymentMonth);
        $customer->addAnnualFee($service, $paymentMonth2);

        $company->addCustomer($customer);

        $company->deleteCustomer($customer);

        $this->assertEquals(0, count($company->getArrayCustomer()));
    }

}
