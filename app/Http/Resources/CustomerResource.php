<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'monthly_due_date' => $this->monthly_due_date->format('Y-m-d'),

            'companies' => $this->companyCustomers->map(function ($companyCustomer) {
                return [
                    'company' => [
                        'id' => $companyCustomer->company->id,
                        'name' => $companyCustomer->company->name,
                        'phone' => $companyCustomer->company->phone,
                        'address' => $companyCustomer->company->address,
                    ],
                    'services' => $companyCustomer->services->map(function ($ccService) {
                        $service = $ccService->service;

                        return [
                            'id' => $service->id,
                            'name' => $service->name,
                            'price' => $service->price,
                            'coin' => [
                                'id' => $service->coin->id,
                                'name' => $service->coin->name,
                            ],
                        ];
                    }),
                ];
            }),
        ];
    }

}
