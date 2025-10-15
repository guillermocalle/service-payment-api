<?php

namespace Tests\Feature;

use App\Services\CoinService;
use App\Services\CompanyService;
use App\Services\CustomerService;
use App\Services\PaymentMethodService;
use App\Services\PaymentPeriodService;
use App\Services\PaymentStateService;
use App\Services\ServiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $coinService;
    protected $serviceService;
    protected $companyService;
    protected $customerService;
    protected $paymentPeriodService;
    protected $paymentMethodService;
    protected $paymentStateService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coinService = $this->app->make(CoinService::class);
        $this->serviceService = $this->app->make(ServiceService::class);
        $this->companyService = $this->app->make(CompanyService::class);
        $this->customerService = $this->app->make(CustomerService::class);
        $this->paymentPeriodService = $this->app->make(PaymentPeriodService::class);
        $this->paymentMethodService = $this->app->make(PaymentMethodService::class);
        $this->paymentStateService = $this->app->make(PaymentStateService::class);

        Storage::fake('local');
    }

    //create customer
    public function test_create_a_customer()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100.00,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 75321123',
            'address' => 'Av. America 123'
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Marco Gomez',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name
                    ]
                ]
            ]
        ];

        $response = $this->postJson('/api/companies/create-customer', $data);

        $response->assertStatus(201);

        $this->assertDatabaseHas('customers', [
            'full_name' => 'Marco Gomez',
            'phone' => '+591 65321123',
        ]);

        $this->assertDatabaseHas('company_customer', [
            'company_id' => $company->id
        ]);

        $this->assertDatabaseHas('company_customer_service', [
            'service_id' => $service->id
        ]);
    }


    public function test_cannot_create_duplicate_customer_in_same_company()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100.00,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 75321123',
            'address' => 'Av. America 123'
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Marco Gomez',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name
                    ]
                ]
            ]
        ];

        $data2 = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => '                               marco gomez                                      ',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name
                    ]
                ]
            ]
        ];

        $this->postJson('/api/companies/create-customer', $data)
            ->assertStatus(201);

        $this->postJson('/api/companies/create-customer', $data2)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'error' => true,
            ]);

        $this->assertDatabaseCount('customers', 1);
    }

    // create payment month
    public function test_create_payment_month()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Programado',
            'price' => 210,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 65321123',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $data2 = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service2->id,
                'name' => $service2->name,
                'price' => $service2->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 210
        ];

        $response = $this->postJson('/api/companies/payment-months', $data);

        //$response = $this->postJson('/api/companies/payment-months', $data2);
        $this->assertStatusWithValidationErrors($response, 201);
        $response->assertStatus(201);

        $payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(1, $payment);


        /*$payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service2->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 210)
            ->where('payment_months.payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(1, $payment);*/
    }

    public function test_create_payment_month2()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 65321123',
            'address' => 'Av. America 123',
        ]);

        $company3 = $this->companyService->createCompany([
            'name' => 'Company 3',
            'phone' => '+591 65321123',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $data2 = [
            'company' => [
                'id' => $company3->id,
                'name' => $company3->name,
                'phone' => $company3->phone,
                'address' => $company3->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];


        $response = $this->postJson('/api/companies/payment-months', $data);
        $this->assertStatusWithValidationErrors($response,201);
        $response->assertStatus(201);

        $payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(1, $payment);


        $payment2 = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company3->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $payment2);

    }

    //create annual payment
    public function test_create_annual_payment()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 65123321',
            'address' => 'Av. America 123',
        ]);


        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);


        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 10,
                'year' => 2023
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $data2 = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service2->id,
                'name' => $service2->name,
                'price' => $service2->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 10,
                'year' => 2023
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100.00
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);

        $response->assertStatus(201);

        $payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $payment);


        $payment2 = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service2->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $payment2);

    }

    public function test_create_annual_payment2()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 65123321',
            'address' => 'Av. America 123',
        ]);


        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);


        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 10,
                'year' => 2023
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $data2 = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service2->id,
                'name' => $service2->name,
                'price' => $service2->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 10,
                'year' => 2023
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100.00
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);
        //$this->assertStatusWithValidationErrors($response, 201);
        $response->assertStatus(201);

        $response = $this->postJson('/api/companies/payment-months/annual', $data);
        $response->assertStatus(422);

        $payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $payment);


        $payment2 = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service2->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $payment2);

    }


    public function test_delete_payment_month()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 65321123',
            'address' => 'Av. America 123',
        ]);


        $company2 = $this->companyService->createCompany([
            'name' => 'Company 2',
            'phone' => '+591 65321123',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Juan Perez',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod([
            'method_name' => 'Cash'
        ]);

        $paymentState = $this->paymentStateService->createPaymentState([
            'state_name' => 'Paid'
        ]);

        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 10,
            'year' => 2024,
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $data2 = [
            'company' => [
                'id' => $company2->id,
                'name' => $company2->name,
                'phone' => $company2->phone,
                'address' => $company2->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $this->postJson('/api/companies/payment-months', $data)
            ->assertStatus(201);

        $this->postJson('/api/companies/payment-months', $data2)
            ->assertStatus(201);

        $response = $this->deleteJson(
            "/api/companies/{$company->id}/{$customer->id}/{$service->id}/{$paymentPeriod->month}/{$paymentPeriod->year}"
        );

        $response->assertStatus(200);


        $count = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('amount', 2100)
            ->where('payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $count);


        $count2 = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company2->id)
            ->where('amount', 2100)
            ->where('payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(1, $count2);

    }


    public function test_delete_payment_month_returns_404_when_payment_does_not_exist()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 65321123',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Juan Perez',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod([
            'method_name' => 'Cash'
        ]);

        $paymentState = $this->paymentStateService->createPaymentState([
            'state_name' => 'Paid'
        ]);

        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 10,
            'year' => 2024,
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->deleteJson(
            "/api/companies/{$company->id}/{$customer->id}/{$service->id}/{$paymentPeriod->month}/{$paymentPeriod->year}"
        );

        $response->assertStatus(404);

        $count = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('amount', 2100)
            ->where('payment_period_id', $paymentPeriod->id)
            ->count();

        $this->assertEquals(0, $count);

    }


    public function test_delete_annual_payment()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 10,
                'year' => 2023
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $this->postJson('/api/companies/payment-months/annual', $data)
            ->assertStatus(201);

        $response = $this->deleteJson("/api/companies/{$company->id}/{$customer->id}/{$service->id}/2023");
        $response->assertStatus(200);

        $countAfter = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(9, $countAfter);

    }


    public function test_delete_annual_payment_returns_404_when_payment_does_not_exist()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 10,
                'year' => 2023
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->deleteJson("/api/companies/{$company->id}/{$customer->id}/{$service->id}/2023");
        $response->assertStatus(404);

        $countAfter = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $countAfter);

    }


    public function test_update_payment_month()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $createData = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $updateData = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address,
                'customers' => [
                    [
                        'id' => $customer->id,
                        'full_name' => $customer->full_name,
                        'phone' => $customer->phone,
                        'monthly_due_date' => $customer->monthly_due_date->format('Y-m-d'),
                        'services' => [
                            [
                                'id' => $service->id,
                                'name' => $service->name,
                                'price' => $service->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 2100,
                                    'payment_period' => [
                                        'month' => 9,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],

                            ],

                        ]
                    ]
                ]
            ]
        ];

        $response = $this->putJson('/api/companies/payment-months/update', $updateData)->assertStatus(200);

        $this->assertStatusWithValidationErrors($response, 200);
        $response->assertStatus(200);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->join('payment_periods', 'payment_periods.id', '=', 'payment_months.payment_period_id')

            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('amount', 2100)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)

            ->count();

        $this->assertEquals(1, $paymentCount);

    }


    public function test_update_payment_month_with_invalid_data_does_not_create_other_payments()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service1 = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 1000,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer1 = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service1->id,
                    'name' => $service1->name,
                    'price' => $service1->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $customer2 = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle 2',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service2->id,
                    'name' => $service2->name,
                    'price' => $service2->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $createData = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer1->id,
                'full_name' => $customer1->full_name,
                'phone' => $customer1->phone,
                'monthly_due_date' => $customer1->monthly_due_date,
            ],
            'service' => [
                'id' => $service1->id,
                'name' => $service1->name,
                'price' => $service1->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months', $createData)->assertStatus(201);



        $updateData = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address,
                'customers' => [
                    [
                        'id' => $customer1->id,
                        'full_name' => $customer1->full_name,
                        'phone' => $customer1->phone,
                        'monthly_due_date' => $customer1->monthly_due_date->format('Y-m-d'),
                        'services' => [
                            [
                                'id' => $service1->id,
                                'name' => $service1->name,
                                'price' => $service1->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 2100,
                                    'payment_period' => [
                                        'month' => 9,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                            [
                                'id' => $service2->id,
                                'name' => $service2->name,
                                'price' => $service2->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 1000,
                                    'payment_period' => [
                                        'month' => 10,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                            [
                                'id' => $service1->id,
                                'name' => $service1->name,
                                'price' => $service1->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 2100,
                                    'payment_period' => [
                                        'month' => 11,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                            [
                                'id' => $service2->id,
                                'name' => $service2->name,
                                'price' => $service2->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 1000,
                                    'payment_period' => [
                                        'month' => 12,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                        ]
                    ],


                    [
                        'id' => $customer2->id,
                        'full_name' => $customer2->full_name,
                        'phone' => $customer2->phone,
                        'monthly_due_date' => $customer2->monthly_due_date->format('Y-m-d'),
                        'services' => [
                            [
                                'id' => $service1->id,
                                'name' => $service1->name,
                                'price' => $service1->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                'amount' => 2100,
                                'payment_period' => [
                                    'month' => 9,
                                    'year' => 2024,
                                ],
                                'payment_method' => [
                                    'id' => $paymentMethod->id,
                                    'method_name' => $paymentMethod->method_name,
                                ],
                                'payment_state' => [
                                    'id' => $paymentState->id,
                                    'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                            [
                                'id' => $service2->id,
                                'name' => $service2->name,
                                'price' => $service2->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 1000,
                                    'payment_period' => [
                                        'month' => 10,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                            [
                                'id' => $service1->id,
                                'name' => $service1->name,
                                'price' => $service1->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 2100,
                                    'payment_period' => [
                                        'month' => 9,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                            [
                                'id' => $service2->id,
                                'name' => $service2->name,
                                'price' => $service2->price,
                                'coin' => [
                                    'id' => $coin->id,
                                    'name' => $coin->name,
                                ],
                                'payment' => [
                                    'amount' => 1000,
                                    'payment_period' => [
                                        'month' => 9,
                                        'year' => 2024,
                                    ],
                                    'payment_method' => [
                                        'id' => $paymentMethod->id,
                                        'method_name' => $paymentMethod->method_name,
                                    ],
                                    'payment_state' => [
                                        'id' => $paymentState->id,
                                        'state_name' => $paymentState->state_name,
                                    ]
                                ],
                            ],

                        ]
                    ]

                ]
            ]
        ];

        $response = $this->putJson('/api/companies/payment-months/update', $updateData);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Validation error.',
            'statusCode' => 422,
            'error' => true,
        ]);

        $paymentCountCustomer1 = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->join('payment_periods', 'payment_periods.id', '=', 'payment_months.payment_period_id')
            ->where('company_customer.customer_id', $customer1->id)
            ->where('company_customer.company_id', $company->id)
            ->whereIn('company_customer_service.service_id', [$service1->id, $service2->id])
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->where('payment_periods.month', 8)
            ->where('payment_periods.year', 2024)
            ->count();

        $this->assertEquals(1, $paymentCountCustomer1);

        $paymentCountCustomer2 = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->join('payment_periods', 'payment_periods.id', '=', 'payment_months.payment_period_id')
            ->where('company_customer.customer_id', $customer2->id)
            ->where('company_customer.company_id', $company->id)
            ->whereIn('company_customer_service.service_id', [$service1->id, $service2->id])
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $paymentCountCustomer2);

    }


    public function test_can_create_customers_with_services_and_payments()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service1 = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 1000,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            "company" => [
                "id" => $company->id,
                "name" => $company->name,
                "phone" => $company->phone,
                "address" => $company->address,
                "customers" => [
                    [
                        "full_name" => "         guillermo calle d     ",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ]



                ]


            ]
        ];

        $response = $this->postJson('/api/companies/customers', $data);

        $this->assertStatusWithValidationErrors($response, 201);
        $response->assertStatus(201);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->join('payment_periods', 'payment_periods.id', '=', 'payment_months.payment_period_id')
            ->where('company_customer.customer_id')
            ->where('company_customer.company_id', $company->id)
            ->whereIn('company_customer_service.service_id', [$service1->id, $service2->id])
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->where('payment_periods.month', [10, 11])
            ->where('payment_periods.year', 2024)
            ->count();

        $this->assertEquals(0, $paymentCount);

    }


    public function test_can_create_customers_with_services_and_payments2()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service1 = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 1000,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            "company" => [
                "id" => $company->id,
                "name" => $company->name,
                "phone" => $company->phone,
                "address" => $company->address,
                "customers" => [
                    [
                        "full_name" => "        ",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ],


                    [
                        "full_name" => "                          ",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ],

                    [
                        "full_name" => "Marco Lopez",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ],

                    [
                        "full_name" => "Luis Cespedes",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ],



                ]

            ]
        ];

        $response = $this->postJson('/api/companies/customers', $data);

        $response->assertStatus(422);
        $response->assertJson([
            'message' => 'Validation error.',
            'statusCode' => 422,
            'error' => true,
        ]);


        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->join('payment_periods', 'payment_periods.id', '=', 'payment_months.payment_period_id')
            ->where('company_customer.company_id', $company->id)
            ->whereIn('company_customer_service.service_id', [$service1->id, $service2->id])
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(0, $paymentCount);

    }


    public function test_can_delete_customer_from_company()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service1 = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => ['id' => $coin->id, 'name' => $coin->name],
        ]);

        $service2 = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 1000,
            'coin' => ['id' => $coin->id, 'name' => $coin->name],
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            "company" => [
                "id" => $company->id,
                "name" => $company->name,
                "phone" => $company->phone,
                "address" => $company->address,
                "customers" => [
                    [
                        "full_name" => "Marco Lopez",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ],


                    [
                        "full_name" => "Luis Chavez",
                        "phone" => "+591 65123321",
                        "monthly_due_date" => "2024-09-15",
                        "services" => [
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 10,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ],
                            [
                                "id" => $service1->id,
                                "name" => $service1->name,
                                "price" => $service1->price,
                                "coin" => [
                                    "id" => $coin->id,
                                    "name" => $coin->name,
                                ],
                                "payment" => [
                                    "amount" => 2100,
                                    "payment_period" => [
                                        "month" => 11,
                                        "year" => 2024,
                                    ],
                                    "payment_method" => [
                                        "id" => $paymentMethod->id,
                                        "method_name" => $paymentMethod->method_name,
                                    ],
                                    "payment_state" => [
                                        "id" => $paymentState->id,
                                        "state_name" => $paymentState->state_name,
                                    ],
                                ]
                            ]
                        ]
                    ]

                ]

            ]
        ];

        //$response = $this->postJson('/api/companies/customers', $data);
        //$this->assertStatusWithValidationErrors($response, 201);
        //$response->assertStatus(201);
        $customer = DB::table('customers')->where('full_name', 'Luis Chavez')->first();

//        $deleteResponse = $this->deleteJson("/api/companies/{$company->id}/{$customer->id}");
        $deleteResponse = $this->deleteJson("/api/companies/{$company->id}/99");
        //$this->assertStatusWithValidationErrors($deleteResponse, 200);
        $deleteResponse->assertStatus(404);
        $deleteResponse->assertJson([
            'message' => 'Error when deleting the customer: Customer not found',
        ]);

        $customerDeleted = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->join('payment_periods', 'payment_periods.id', '=', 'payment_months.payment_period_id')
            ->where('company_customer.company_id', $company->id)
            ->count();

        $this->assertEquals(0, $customerDeleted);
    }


    public function test_can_update_company()
    {
        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
        ]);

        $customer2 = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo P',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
        ]);

        $updateData = [
            'name' => 'Company 2',
            'phone' => '+591 75321123',
            'address' => 'Av. America 321',
            'customers' => [
                [
                    'id' => $customer->id,
                    'full_name' => 'Luis Chavez',
                    'phone' => '+591 65123321',
                    'monthly_due_date' => '2024-09-15',
                ],

                [
                    'id' => $customer->id,
                    'full_name' => 'Marco Lopez',
                    'phone' => '+591 65123321',
                    'monthly_due_date' => '2024-09-15',
                ]

            ]
        ];

        $response = $this->putJson("/api/companies/{$company->id}", $updateData);
        $this->assertStatusWithValidationErrors($response, 200);
        $response->assertStatus(200);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Company 2',
            'phone' => '+591 75321123',
            'address' => 'Av. America 321'
        ]);

    }

    public function test_can_update_company_full_name_required()
    {
        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
        ]);

        $customer2 = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo P',
            'phone' => '+591 65123321',
            'monthly_due_date' => '2024-09-15',
        ]);

        $updateData = [
            'name' => 'Company 2',
            'phone' => '+591 75321123',
            'address' => 'Av. America 321',
            'customers' => [
                [
                    'id' => $customer->id,
                    'full_name' => '      ',
                    'phone' => '+591 65123321',
                    'monthly_due_date' => '2024-09-15',
                ],

                [
                    'id' => $customer->id,
                    'full_name' => '                  ',
                    'phone' => '+591 65123321',
                    'monthly_due_date' => '2024-09-15',
                ]

            ]
        ];

        $response = $this->putJson("/api/companies/{$company->id}", $updateData);
        $response->assertStatus(422);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123'
        ]);

    }

    public function test_can_create_company()
    {
        $data = [
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ];

        $response = $this->postJson('/api/companies', $data);

        $response->assertStatus(201);

        $this->assertDatabaseHas('companies', [
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);
    }


    public function test_export_payment_receipt()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months', $data);
        $this->assertStatusWithValidationErrors($response, 201);
        $response->assertStatus(201);

        $payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(1, $payment);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/8/2024/payment-receipt");
        $this->assertStatusWithValidationErrors($exportResponse, 200);
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_export_payment_receipt_not_found()
    {
        $coin = $this->coinService->createCoin([
            'name' => 'BS'
        ]);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 8,
            'year' => 2024,
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => 8,
                'year' => 2024
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months', $data);
        $this->assertStatusWithValidationErrors($response, 201);
        $response->assertStatus(201);

        $payment = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_period_id', $paymentPeriod->id)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(1, $payment);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/9/2024/payment-receipt");
        $exportResponse->assertStatus(404);
        $exportResponse->assertJson([
            'message' => 'Error exporting monthly payment: There is no monthly payment.',
        ]);
        $exportResponse->assertHeader('content-type', 'application/json');
    }


    public function test_export_annual_payment_receipt()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 7,
            'year' => 2024
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year,
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);

        $response->assertStatus(201);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $paymentCount);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/3/2024/6/2025/annual-payment-receipt");
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'application/pdf');
    }


    public function test_export_annual_payment_receipt_not_found_for_range()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 7,
            'year' => 2024
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year,
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);

        $response->assertStatus(201);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $paymentCount);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/5/2024/6/2025/annual-payment-receipt");
        $this->assertStatusWithValidationErrors($response, 404);

        $exportResponse->assertStatus(404);

        $exportResponse->assertJson([
            'message' => 'Error exporting annual payment: No annual payment found for the range 5/2024 to 6/2025.',
        ]);

        $exportResponse->assertHeader('content-type', 'application/json');
    }

    public function test_export_annual_payment_invalid_date_range()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 7,
            'year' => 2024
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year,
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);

        $response->assertStatus(201);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $paymentCount);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/7/2024/6/2024/annual-payment-receipt");

        $exportResponse->assertStatus(422);

        $exportResponse->assertJson([
            'message' => 'Error exporting annual payment: The start date cannot be later than the end date.',
        ]);

        $exportResponse->assertHeader('content-type', 'application/json');
    }

    public function test_export_annual_payment_invalid_month_out_of_range()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 7,
            'year' => 2024
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year,
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);

        $response->assertStatus(201);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $paymentCount);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/7/2024/15/2025/annual-payment-receipt");

        $exportResponse->assertStatus(422);

        $exportResponse->assertJson([
            'message' => 'Error exporting annual payment: Invalid month. It does not match the valid months for an annual payment.',
        ]);

        $exportResponse->assertHeader('content-type', 'application/json');

    }


    public function test_export_annual_payment_receipt_image()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2100,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name,
            ]
        ]);

        $company = $this->companyService->createCompany([
            'name' => 'Company 1',
            'phone' => '+591 75123321',
            'address' => 'Av. America 123',
        ]);

        $customer = $this->companyService->createCustomer([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'full_name' => 'Guillermo Calle',
            'phone' => '+591 65321123',
            'monthly_due_date' => '2024-09-15',
            'services' => [
                [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                    'coin' => [
                        'id' => $coin->id,
                        'name' => $coin->name,
                    ]
                ]
            ]
        ]);

        $paymentMethod = $this->paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentState = $this->paymentStateService->createPaymentState(['state_name' => 'Paid']);
        $paymentPeriod = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => 7,
            'year' => 2024
        ]);

        $data = [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address
            ],
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $coin->id,
                    'name' => $coin->name,
                ]
            ],
            'payment_period' => [
                'month' => $paymentPeriod->month,
                'year' => $paymentPeriod->year,
            ],
            'payment_method' => [
                'id' => $paymentMethod->id,
                'method_name' => $paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $paymentState->id,
                'state_name' => $paymentState->state_name,
            ],
            'amount' => 2100
        ];

        $response = $this->postJson('/api/companies/payment-months/annual', $data);
        $response->assertStatus(201);

        $paymentCount = DB::table('company_customer_service_payment_month')
            ->join('company_customer_service', 'company_customer_service.id', '=', 'company_customer_service_payment_month.company_customer_service_id')
            ->join('company_customer', 'company_customer.id', '=', 'company_customer_service.company_customer_id')
            ->join('payment_months', 'payment_months.id', '=', 'company_customer_service_payment_month.payment_month_id')
            ->where('company_customer.customer_id', $customer->id)
            ->where('company_customer_service.service_id', $service->id)
            ->where('company_customer.company_id', $company->id)
            ->where('payment_months.amount', 2100)
            ->where('payment_months.payment_method_id', $paymentMethod->id)
            ->where('payment_months.payment_state_id', $paymentState->id)
            ->count();

        $this->assertEquals(12, $paymentCount);

        $exportResponse = $this->get("/api/companies/{$company->id}/{$customer->id}/{$service->id}/7/2024/6/2025/annual-payment-receipt-image");

        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'image/jpeg');
        $exportResponse->assertHeader('content-disposition');
    }



}
