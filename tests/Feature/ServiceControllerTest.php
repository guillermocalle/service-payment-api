<?php

namespace Tests\Feature;

use App\Services\CoinService;
use App\Services\ServiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $coinService;
    protected $serviceService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coinService = app(CoinService::class);
        $this->serviceService = app(ServiceService::class);
    }

    public function test_can_list_services()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 1000,
            'coin' => ['id' => $coin->id],
        ]);

        $this->serviceService->createService([
            'name' => 'Desarrollador',
            'price' => 1500,
            'coin' => ['id' => $coin->id],
        ]);

        $response = $this->getJson('/api/services');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'message' => 'Service list.',
                'error' => false,
            ]);
    }

    public function test_can_create_a_service()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $data = [
            'name' => 'Diseñador',
            'price' => 1500,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ],
        ];

        $response = $this->postJson('/api/services', $data);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Service created.',
                'statusCode' => 201,
                'error' => false,
            ]);

        $this->assertDatabaseHas('services', [
            'name' => 'Diseñador',
            'price' => 1500,
            'coin_id' => $coin->id,
        ]);
    }

    public function test_cannot_create_duplicate_service_name()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $data = [
            'name' => 'Desarrollador',
            'price' => 1500,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ],
        ];

        $this->postJson('/api/services', $data)
            ->assertStatus(201)
            ->assertJson([
                'message' => 'Service created.',
                'statusCode' => 201,
                'error' => false,
            ]);

        $this->assertDatabaseHas('services', [
            'name' => 'Desarrollador',
        ]);

        $this->postJson('/api/services', $data)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'error' => true,
            ]);
    }

    public function test_can_show_a_service_by_id()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2000,
            'coin' => [
                'id' => $coin->id,
            ],
        ]);

        $response = $this->getJson("/api/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Service found',
                'error' => false,
            ]);

        $this->assertDatabaseHas('services', [
            'name' => 'Programador',
            'coin_id' => $coin->id,
        ]);
    }

    public function test_can_update_a_service()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $service = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 1000,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ],
        ]);

        $updateData = [
            'name' => 'Programador Web',
            'price' => 1500,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ]
        ];

        $response = $this->putJson("/api/services/{$service->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Service updated.',
                'statusCode' => 200,
                'error' => false,
            ]);

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Programador Web',
            'price' => 1500,
            'coin_id' => $coin->id,
        ]);
    }


    public function test_cannot_update_service_to_duplicate_name()
    {
        $coin = $this->coinService->createCoin(['name' => 'BS']);

        $first = $this->serviceService->createService([
            'name' => 'Diseñador',
            'price' => 1500,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ]
        ]);

        $second = $this->serviceService->createService([
            'name' => 'Programador',
            'price' => 2000,
            'coin' => [
                'id' => $coin->id,
                'name' => $coin->name
            ]
        ]);

        $response = $this->putJson("/api/services/{$second->id}", [
            'name' => 'Diseñador',
            'price' => 1500,
            'coin' => ['id' => $coin->id],
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation error.',
                'statusCode' => 422,
                'error' => true,
            ]);

        $this->assertDatabaseHas('services', [
            'id' => $second->id,
            'name' => 'Programador',
        ]);

        $this->assertDatabaseCount('services', 2);
    }




}
