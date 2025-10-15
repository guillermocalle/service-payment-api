<?php

namespace Tests\Feature;

use App\Services\PaymentMethodService;
use App\Services\PaymentMonthService;
use App\Services\PaymentPeriodService;
use App\Services\PaymentStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class PaymentMonthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $paymentMonthService;

    protected $paymentPeriodService;
    protected $paymentMethodService;
    protected $paymentStateService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paymentMonthService = app(PaymentMonthService::class);

        $this->paymentPeriodService = app(PaymentPeriodService::class)
            ->createPaymentPeriod(['month' => 1, 'year' => 2024]);

        $this->paymentMethodService = app(PaymentMethodService::class)
            ->createPaymentMethod(['method_name' => 'Cash']);

        $this->paymentStateService = app(PaymentStateService::class)
            ->createPaymentState(['state_name' => 'Paid']);
    }

    public function test_can_list_payment_months()
    {
        $this->paymentMonthService->createPaymentMonth([
            'amount' => 100.00,
            'payment_period_id' => $this->paymentPeriodService->id,
            'payment_method_id' => $this->paymentMethodService->id,
            'payment_state_id' => $this->paymentStateService->id,
        ]);

        $response = $this->getJson('/api/payment-months');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment Month list.',
                'error' => false,
            ]);
    }

    public function test_can_show_a_payment_month_by_id()
    {
        $paymentMonth = $this->paymentMonthService->createPaymentMonth([
            'amount' => 150.00,
            'payment_period_id' => $this->paymentPeriodService->id,
            'payment_method_id' => $this->paymentMethodService->id,
            'payment_state_id' => $this->paymentStateService->id,
        ]);

        $response = $this->getJson("/api/payment-months/{$paymentMonth->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment Month found',
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_months', [
            'id' => $paymentMonth->id,
            'amount' => 150.00,
        ]);
    }



}
