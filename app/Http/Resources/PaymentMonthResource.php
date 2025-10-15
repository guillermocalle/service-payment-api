<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMonthResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $relation = optional($this->companyCustomerServices)->first();

        if (!$relation || !$relation->companyCustomer || !$relation->service) {
            return [
                'id' => $this->id,
                'amount' => $this->amount,
                'error' => 'Missing associated company, customer, or service data.',
            ];
        }

        $customer = $relation->companyCustomer->customer;
        $company = $relation->companyCustomer->company;
        $service = $relation->service;

        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'customer' => [
                'id' => $customer->id,
                'full_name' => $customer->full_name,
                'phone' => $customer->phone,
                'monthly_due_date' => $customer->monthly_due_date->format('Y-m-d'),
            ],
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'phone' => $company->phone,
                'address' => $company->address,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'coin' => [
                    'id' => $service->coin->id,
                    'name' => $service->coin->name,
                ],
            ],
            'payment_period' => [
                'id' => $this->paymentPeriod->id,
                'month' => $this->paymentPeriod->month,
                'year' => $this->paymentPeriod->year,
            ],
            'payment_method' => [
                'id' => $this->paymentMethod->id,
                'method_name' => $this->paymentMethod->method_name,
            ],
            'payment_state' => [
                'id' => $this->paymentState->id,
                'state_name' => $this->paymentState->state_name,
            ],
        ];
    }

}
