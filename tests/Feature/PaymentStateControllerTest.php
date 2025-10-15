<?php

namespace Tests\Feature;

use App\Models\PaymentState;
use App\Models\User;
use App\Models\UserState;
use App\Services\PaymentStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class PaymentStateControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_payment_states()
    {
        $paymentStateService = app(PaymentStateService::class);

        $paymentStateService->createPaymentState(['state_name' => 'Pending']);
        $paymentStateService->createPaymentState(['state_name' => 'Paid']);

        $response = $this->getJson('/api/payment-states');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'message' => 'Payment State list.',
                'error' => false,
            ]);

    }

    public function test_can_create_a_payment_state()
    {
        $data = [
            'state_name' => 'b',
        ];

        $response = $this->postJson('/api/payment-states', $data);

        $response->assertStatus(201);

        $response->assertJson([
            'message' => 'Payment State created.',
            'statusCode' => 201,
            'error' => false,
        ]);

        $this->assertDatabaseHas('payment_states', [
            'state_name' => 'b',
        ]);

    }


    public function test_cannot_create_duplicate_payment_state()
    {
        $data1 = ['state_name' => 'Pending'];
        $data2 = ['state_name' => 'Pending'];

        $this->postJson('/api/payment-states', $data1)
            ->assertStatus(201)
            ->assertJson([
                'message' => 'Payment State created.',
                'statusCode' => 201,
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_states', [
            'state_name' => 'Pending',
        ]);

        $this->postJson('/api/payment-states', $data2)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'error' => true,
            ]);
    }


    public function test_can_show_a_payment_state_by_id()
    {
        $paymentStateService = app(PaymentStateService::class);
        $paymentState = $paymentStateService->createPaymentState(['state_name' => 'Pending']);

        $response = $this->getJson("/api/payment-states/{$paymentState->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment State found',
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_states', [
            'state_name' => 'Pending',
        ]);

    }


    public function test_cannot_show_payment_state_with_invalid_id()
    {
        $response = $this->getJson('/api/payment-states/100');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Payment State Not Found',
                'error' => true,
            ]);
    }

    public function test_can_update_a_payment_state()
    {
        $paymentStateService = app(PaymentStateService::class);
        $paymentState = $paymentStateService->createPaymentState(['state_name' => 'Pending']);

        $updateData = [
            'state_name' => 'Paid'
        ];

        $response = $this->putJson("/api/payment-states/{$paymentState->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment State updated.',
                'statusCode' => 200,
                'error' => false,
            ]);

        $this->assertDatabaseHas('payment_states', [
            'state_name' => 'Paid',
        ]);

    }


    public function test_cannot_update_payment_state_to_duplicate_name()
    {
        $paymentStateService = app(PaymentStateService::class);
        $first = $paymentStateService->createPaymentState(['state_name' => 'Pending']);

        $second = $paymentStateService->createPaymentState(['state_name' => 'Paid']);

        $response = $this->putJson("/api/payment-states/{$second->id}", [
            'state_name' => 'Pending'
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'statusCode' => 422,
                'error' => true,
            ]);

        $this->assertDatabaseHas('payment_states', [
            'state_name' => 'Paid',
        ]);

        $this->assertDatabaseCount('payment_states', 2);

    }

}
