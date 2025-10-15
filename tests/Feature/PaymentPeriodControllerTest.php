<?php

namespace Tests\Feature;

use App\Services\PaymentPeriodService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class PaymentPeriodControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_payment_periods()
    {
        $paymentPeriodService = app(PaymentPeriodService::class);

        $paymentPeriodService->createPaymentPeriod(['month' => 1, 'year' => 2024]);
        $paymentPeriodService->createPaymentPeriod(['month' => 2, 'year' => 2024]);

        $response = $this->getJson('/api/payment-periods');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'message' => 'Payment Period list.',
                'error' => false,
            ]);
    }

    public function test_can_create_a_payment_period()
    {
        $data = ['month' => 3, 'year' => 2025];

        $response = $this->postJson('/api/payment-periods', $data);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Payment Period created.',
                'statusCode' => 201,
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_periods', $data);
    }

    public function test_cannot_create_duplicate_payment_period()
    {
        $data = ['month' => 4, 'year' => 2025];

        $this->postJson('/api/payment-periods', $data)
            ->assertStatus(201);

        $this->postJson('/api/payment-periods', $data)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Error when creating the payment period.: Payment Period already exists.',
                'error' => true,
            ]);
    }

    public function test_can_show_a_payment_period_by_id()
    {
        $paymentPeriodService = app(PaymentPeriodService::class);
        $paymentPeriod = $paymentPeriodService->createPaymentPeriod(['month' => 5, 'year' => 2024]);

        $response = $this->getJson("/api/payment-periods/{$paymentPeriod->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment Period found',
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_periods', [
            'month' => 5,
            'year' => 2024,
        ]);
    }

    public function test_cannot_show_payment_period_with_invalid_id()
    {
        $response = $this->getJson('/api/payment-periods/999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Payment Period Not Found',
                'error' => true,
            ]);
    }

    public function test_can_update_a_payment_period()
    {
        $paymentPeriodService = app(PaymentPeriodService::class);
        $paymentPeriod = $paymentPeriodService->createPaymentPeriod(['month' => 6, 'year' => 2024]);

        $updateData = ['month' => 7, 'year' => 2025];

        $response = $this->putJson("/api/payment-periods/{$paymentPeriod->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment Period updated.',
                'statusCode' => 200,
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_periods', $updateData);
    }

    public function test_cannot_update_payment_period_to_duplicate()
    {
        $paymentPeriodService = app(PaymentPeriodService::class);

        $first = $paymentPeriodService->createPaymentPeriod(['month' => 8, 'year' => 2024]);
        $second = $paymentPeriodService->createPaymentPeriod(['month' => 9, 'year' => 2025]);

        $response = $this->putJson("/api/payment-periods/{$second->id}", [
            'month' => 8,
            'year' => 2024,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Error when updating the payment period: Payment Period already exists.',
                'statusCode' => 422,
                'error' => true,
            ]);

        $this->assertDatabaseHas('payment_periods', [
            'month' => 9,
            'year' => 2025,
        ]);

        $this->assertDatabaseCount('payment_periods', 2);
    }

}
