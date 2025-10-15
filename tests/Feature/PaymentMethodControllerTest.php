<?php

namespace Tests\Feature;

use App\Services\PaymentMethodService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class PaymentMethodControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_payment_methods()
    {
        $paymentMethodService = app(PaymentMethodService::class);

        $paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $paymentMethodService->createPaymentMethod(['method_name' => 'Bank Transfer']);

        $response = $this->getJson('/api/payment-methods');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'message' => 'Payment Method list.',
                'error' => false,
            ]);

    }

    public function test_can_create_a_payment_method()
    {
        $data = [
            'method_name' => 'Cash',
        ];

        $response = $this->postJson('/api/payment-methods', $data);

        $response->assertStatus(201);

        $response->assertJson([
            'message' => 'Payment Method created.',
            'statusCode' => 201,
            'error' => false,
        ]);

        $this->assertDatabaseHas('payment_methods', [
            'method_name' => 'Cash',
        ]);

    }

    public function test_cannot_create_duplicate_payment_method()
    {
        $data1 = ['method_name' => 'Cash'];
        $data2 = ['method_name' => 'Cash'];

        $this->postJson('/api/payment-methods', $data1)
            ->assertStatus(201)
            ->assertJson([
                'message' => 'Payment Method created.',
                'statusCode' => 201,
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_methods', [
            'method_name' => 'Cash',
        ]);

        $this->postJson('/api/payment-methods', $data2)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'error' => true,
            ]);
    }

    public function test_can_show_a_payment_method_by_id()
    {
        $paymentMethodService = app(PaymentMethodService::class);
        $paymentMethod = $paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);

        $response = $this->getJson("/api/payment-methods/{$paymentMethod->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment Method found',
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_methods', [
            'method_name' => 'Cash',
        ]);

    }

    public function test_cannot_show_payment_method_with_invalid_id()
    {
        $response = $this->getJson('/api/payment-methods/100');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Payment Method Not Found',
                'error' => true,
            ]);
    }

    public function test_can_update_a_payment_method()
    {
        $paymentMethodService = app(PaymentMethodService::class);
        $paymentMethod = $paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);

        $updateData = [
            'method_name' => 'Bank Transfer'
        ];

        $response = $this->putJson("/api/payment-methods/{$paymentMethod->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment Method updated.',
                'statusCode' => 200,
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_methods', [
            'method_name' => 'Bank Transfer',
        ]);

    }

    public function test_cannot_update_payment_method_to_duplicate_name()
    {
        $paymentMethodService = app(PaymentMethodService::class);
        $first = $paymentMethodService->createPaymentMethod(['method_name' => 'Cash']);
        $second = $paymentMethodService->createPaymentMethod(['method_name' => 'Bank Transfer']);

        $response = $this->putJson("/api/payment-methods/{$second->id}", [
            'method_name' => 'Cash'
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'statusCode' => 422,
                'error' => true,
            ]);

        $this->assertDatabaseHas('payment_methods', [
            'method_name' => 'Bank Transfer',
        ]);

        $this->assertDatabaseCount('payment_methods', 2);
    }

}
