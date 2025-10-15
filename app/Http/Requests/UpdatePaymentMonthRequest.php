<?php

namespace App\Http\Requests;

use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\PaymentState;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdatePaymentMonthRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company.id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'company.name' => ['required', 'string'],
            'company.phone' => ['required', 'string'],
            'company.address' => ['required', 'string'],

            'company.customers' => ['required', 'array', 'min:1'],
            'company.customers.*.id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'company.customers.*.full_name' => ['required', 'string'],
            'company.customers.*.phone' => ['required', 'string'],
            'company.customers.*.monthly_due_date' => ['required', 'date_format:Y-m-d'],

            'company.customers.*.services' => ['required', 'array', 'min:1'],
            'company.customers.*.services.*.id' => ['required', 'integer', Rule::exists('services', 'id')],
            'company.customers.*.services.*.name' => ['required', 'string'],
            'company.customers.*.services.*.price' => ['required', 'numeric', 'gt:0'],
            'company.customers.*.services.*.coin.id' => ['required', 'integer', Rule::exists('coins', 'id')],
            'company.customers.*.services.*.coin.name' => ['required', 'string'],

            'company.customers.*.services.*.payment.id' => ['nullable', 'integer', Rule::exists('payment_months', 'id')],
            'company.customers.*.services.*.payment.amount' => ['required', 'numeric', 'gt:0'],
            'company.customers.*.services.*.payment.payment_period.month' => ['required', 'integer', 'between:1,12'],
            'company.customers.*.services.*.payment.payment_period.year' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 2)],
            'company.customers.*.services.*.payment.payment_method.id' => ['required', 'integer', Rule::exists('payment_methods', 'id')],
            'company.customers.*.services.*.payment.payment_method.method_name' => ['required', 'string'],
            'company.customers.*.services.*.payment.payment_state.id' => ['required', 'integer', Rule::exists('payment_states', 'id')],
            'company.customers.*.services.*.payment.payment_state.state_name' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $companyInput = $this->input('company');
            $company = \App\Models\Company::find($companyInput['id']);

            if ($company) {
                if ($company->name !== $companyInput['name']) {
                    $validator->errors()->add('company.name', 'The name does not match the selected company.');
                }
                if ($company->phone !== $companyInput['phone']) {
                    $validator->errors()->add('company.phone', 'The phone does not match the selected company.');
                }
                if ($company->address !== $companyInput['address']) {
                    $validator->errors()->add('company.address', 'The address does not match the selected company.');
                }
            }

            $seenCombinations = [];
            $seenPaymentIds = [];

            foreach ($this->input('company.customers', []) as $custIndex => $customer) {
                $customerModel = \App\Models\Customer::find($customer['id']);
                if (!$customerModel) continue;

                foreach ($customer['services'] ?? [] as $serviceIndex => $service) {
                    $serviceModel = \App\Models\Service::with('coin')->find($service['id']);
                    if (!$serviceModel) continue;

                    if ($service['name'] !== $serviceModel->name) {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.name", 'The service name does not match.');
                    }

                    if ((float)$service['price'] !== (float)$serviceModel->price) {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.price", 'The service price does not match.');
                    }

                    if ($service['coin']['name'] !== $serviceModel->coin->name) {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.coin.name", 'The coin name does not match.');
                    }

                    $payment = $service['payment'];

                    if ((float)$payment['amount'] !== (float)$serviceModel->price) {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.amount", 'The amount must match the service price.');
                    }

                    $method = $payment['payment_method'];
                    if (!\App\Models\PaymentMethod::where('id', $method['id'])->where('method_name', $method['method_name'])->exists()) {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.payment_method", 'Invalid payment method.');
                    }

                    $state = \App\Models\PaymentState::find($payment['payment_state']['id']);
                    if (!$state || $state->state_name !== $payment['payment_state']['state_name'] || $state->state_name !== 'Paid') {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.payment_state", "Only 'Paid' state is allowed and must match.");
                    }

                    $month = $payment['payment_period']['month'];
                    $year = $payment['payment_period']['year'];
                    $comboKey = "{$customer['id']}_{$service['id']}_{$month}_{$year}";

                    $paymentId = $payment['id'] ?? null;

                    if (!$paymentId && in_array($comboKey, $seenCombinations)) {
                        $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.payment_period", "Duplicate monthly payment for the same service and period in this request.");
                        continue;
                    }

                    $seenCombinations[] = $comboKey;

                    $existingPayment = \App\Models\PaymentMonth::whereHas('companyCustomerServices', function ($q) use ($customer, $service, $companyInput) {
                        $q->whereHas('companyCustomer', fn($q2) =>
                        $q2->where('customer_id', $customer['id'])->where('company_id', $companyInput['id'])
                        )->where('service_id', $service['id']);
                    })
                        ->whereHas('paymentPeriod', fn($q3) =>
                        $q3->where('month', $month)->where('year', $year)
                        )
                        ->when($paymentId, fn($query) => $query->where('id', '!=', $paymentId))
                        ->first();

                    if ($existingPayment) {
                        $validator->errors()->add(
                            "company.customers.$custIndex.services.$serviceIndex.payment",
                            "A monthly payment already exists for this service and period."
                        );
                    }

                    if ($paymentId) {
                        if (in_array($paymentId, $seenPaymentIds)) {
                            $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.id", "Duplicate payment ID.");
                            continue;
                        }
                        $seenPaymentIds[] = $paymentId;

                        $paymentModel = \App\Models\PaymentMonth::find($paymentId);
                        if (!$paymentModel) {
                            $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.id", "Payment ID does not exist.");
                            continue;
                        }

                        $match = $paymentModel->companyCustomerServices()
                            ->whereHas('companyCustomer', fn($q) =>
                            $q->where('customer_id', $customer['id'])->where('company_id', $companyInput['id'])
                            )
                            ->where('service_id', $service['id'])
                            ->exists();

                        if (!$match) {
                            $validator->errors()->add("company.customers.$custIndex.services.$serviceIndex.payment.id", "Payment is not associated with the given customer and service.");
                        }
                    }
                }
            }
        });
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            ApiResponse::error('Validation error.', 422, $validator->errors()->all())
        );
    }

}
