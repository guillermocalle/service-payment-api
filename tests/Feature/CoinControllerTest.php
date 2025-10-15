<?php

namespace Tests\Feature;

use App\Services\CoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CoinControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_coins()
    {
        $coinService = app(CoinService::class);

        $coinService->createCoin(['name' => 'BS']);
        $coinService->createCoin(['name' => 'USD']);

        $response = $this->getJson('/api/coins');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'message' => 'Coin list.',
                'error' => false,
            ]);

    }

    public function test_can_create_a_coin()
    {
        $data = [
            'name' => 'BS',
        ];

        $response = $this->postJson('/api/coins', $data);

        $response->assertStatus(201);

        $response->assertJson([
            'message' => 'Coin created.',
            'statusCode' => 201,
            'error' => false,
        ]);

        $this->assertDatabaseHas('coins', [
            'name' => 'BS',
        ]);

    }

    public function test_cannot_create_duplicate_coin()
    {
        $data1 = ['name' => 'BS'];
        $data2 = ['name' => 'BS'];

        $this->postJson('/api/coins', $data1)
            ->assertStatus(201)
            ->assertJson([
                'message' => 'Coin created.',
                'statusCode' => 201,
                'error' => false,
            ]);

        $this->postJson('/api/coins', $data2)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'error' => true,
            ]);

        $this->assertDatabaseCount('coins', 1);


    }

    public function test_can_show_a_coin_by_id()
    {
        $coinService = app(CoinService::class);
        $coin = $coinService->createCoin(['name' => 'BS']);

        $response = $this->getJson("/api/coins/{$coin->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Coin found',
                'error' => false,
            ]);

        $this->assertDatabaseHas('coins', [
            'name' => 'BS',
        ]);

    }

    public function test_cannot_show_coin_with_invalid_id()
    {
        $response = $this->getJson('/api/coins/100');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Coin Not Found',
                'error' => true,
            ]);
    }

    public function test_can_update_a_coin()
    {
        $coinService = app(CoinService::class);
        $coin = $coinService->createCoin(['name' => 'BS']);

        $updateData = [
            'name' => 'USD'
        ];

        $response = $this->putJson("/api/coins/{$coin->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Coin updated.',
                'statusCode' => 200,
                'error' => false,
            ]);

        $this->assertDatabaseHas('coins', [
            'name' => 'USD',
        ]);

    }

    public function test_cannot_update_coin_to_duplicate_name()
    {
        $coinService = app(CoinService::class);
        $coinService->createCoin(['name' => 'BS']);
        $second = $coinService->createCoin(['name' => 'USD']);

        $response = $this->putJson("/api/coins/{$second->id}", [
            'name' => 'BS'
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'statusCode' => 422,
                'error' => true,
            ]);

        $this->assertDatabaseHas('coins', [
            'name' => 'USD',
        ]);

        $this->assertDatabaseCount('coins', 2);

    }


}
