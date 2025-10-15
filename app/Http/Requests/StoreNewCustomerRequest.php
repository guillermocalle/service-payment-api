<?php

namespace App\Http\Requests;

use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\PaymentState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreNewCustomerRequest extends FormRequest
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
            'company.phone' => ['required', 'string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/'],
            'company.address' => ['required', 'string'],

            'company.customers' => ['required', 'array', 'min:1'],
            //'company.customers.*.full_name' => ['required', 'string', 'max:100', 'unique:customers,full_name'],
            'company.customers.*.full_name' => ['required', 'string', 'max:255', 'regex:/^(?!\s*$).+/'],
            'company.customers.*.phone' => ['required', 'string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/'],
            'company.customers.*.monthly_due_date' => ['required', 'date_format:Y-m-d'],

            'company.customers.*.services' => ['required', 'array', 'min:1'],
            'company.customers.*.services.*.id' => ['required', 'integer', Rule::exists('services', 'id')],
            'company.customers.*.services.*.price' => ['required', 'numeric', 'gt:0'],
            'company.customers.*.services.*.coin.id' => ['required', 'integer', Rule::exists('coins', 'id')],
            'company.customers.*.services.*.payment.amount' => ['required', 'numeric', 'gt:0'],
            'company.customers.*.services.*.payment.payment_period.month' => ['required', 'integer', 'between:1,12'],
            'company.customers.*.services.*.payment.payment_period.year' => ['required', 'integer', 'min:1900', 'max:' . date('Y')],
            'company.customers.*.services.*.payment.payment_method.id' => ['required', 'integer', Rule::exists('payment_methods', 'id')],
            'company.customers.*.services.*.payment.payment_method.method_name' => ['required', 'string'],
            'company.customers.*.services.*.payment.payment_state.id' => ['required', 'integer', Rule::exists('payment_states', 'id')],
            'company.customers.*.services.*.payment.payment_state.state_name' => ['required', 'string'],
        ];
    }

    public function messages()
    {
        return [
            'company.customers.*.monthly_due_date.date_format' => 'The monthly due date must match the format YYYY-mm-dd.',
            'company.customers.*.full_name.required' => 'The full name is required.',
        ];
    }

    protected function withValidator(\Illuminate\Validation\Validator $validator)
    {
        $validator->after(function ($validator) {

            $companyId = $this->input('company.id');
            $companyName = $this->input('company.name');
            $companyPhone = $this->input('company.phone');
            $companyAddress = $this->input('company.address');

            $company = \App\Models\Company::find($companyId);

            if ($company) {
                if ($company->name !== $companyName) {
                    $validator->errors()->add('company.name', 'The name does not match the selected company.');
                }

                if ($company->phone !== $companyPhone) {
                    $validator->errors()->add('company.phone', 'The phone does not match the selected company.');
                }

                if ($company->address !== $companyAddress) {
                    $validator->errors()->add('company.address', 'The address does not match the selected company.');
                }
            }

            $customers = $this->input('company.customers', []);

            foreach ($customers as $custIndex => $customer) {

                $normalizedName = strtolower(trim($customer['full_name']));
                $exists = Customer::whereRaw('LOWER(TRIM(full_name)) = ?', [$normalizedName])
                    ->whereHas('companies', fn($q) => $q->where('companies.id', $companyId))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        "company.customers.$custIndex.full_name",
                        "The customer '{$customer['full_name']}' already exists in this company"
                    );
                }

                $combinations = [];

                foreach ($customer['services'] ?? [] as $serviceIndex => $service) {

                    $ps = $service['payment']['payment_state'];

                    if (isset($ps['id'], $ps['state_name'])) {
                        $state = \App\Models\PaymentState::find($ps['id']);

                        if (!$state) {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.payment_state.id",
                                "The selected payment state does not exist."
                            );
                        } elseif ($state->state_name !== $ps['state_name']) {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.payment_state",
                                "The id and payment state name do not match."
                            );
                        } elseif ($state->state_name !== 'Paid') {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.payment_state",
                                "Only the 'Paid' status is allowed when creating a payment."
                            );
                        }
                    }

                    $serviceId = $service['id'];
                    $month = $service['payment']['payment_period']['month'];
                    $year = $service['payment']['payment_period']['year'];

                    if ($serviceId && $month && $year) {
                        $key = "{$serviceId}-{$month}-{$year}";

                        if (isset($combinations[$key])) {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.payment_period",
                                "Duplicate payments for the same service in the same period are not allowed."
                            );
                        } else {
                            $combinations[$key] = true;
                        }
                    }

                    if ($serviceId) {
                        $serviceModel = \App\Models\Service::with('coin')->find($serviceId);

                        if ($serviceModel) {
                            if ($service['name'] !== $serviceModel->name) {
                                $validator->errors()->add(
                                    "company.customers.$custIndex.services.$serviceIndex.name",
                                    //'company.customers.services.name',
                                    "The service name does not match the selected service."
                                );
                            }

                            if ((float) $service['price'] !== (float) $serviceModel->price) {
                                $validator->errors()->add(
                                    "company.customers.$custIndex.services.$serviceIndex.price",
                                    "The service price does not match the selected service."
                                );
                            }

                            $coinInput = $service['coin'];

                            if (isset($coinInput['name'])) {
                                if ($coinInput['name'] !== $serviceModel->coin->name) {
                                    $validator->errors()->add(
                                        "company.customers.$custIndex.services.$serviceIndex.coin.name",
                                        "The coin name does not match the selected coin."
                                    );
                                }
                            }
                        }
                    }

                    $paymentAmount = $service['payment']['amount'];

                    if ($paymentAmount && $serviceModel) {
                        if ((float) $paymentAmount !== (float) $serviceModel->price) {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.amount",
                                "The payment amount must match the price of the selected service."
                            );
                        }
                    }

                    $pm = $service['payment']['payment_method'];

                    if (isset($pm['id'], $pm['method_name'])) {
                        $method = \App\Models\PaymentMethod::find($pm['id']);

                        if (!$method) {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.payment_method.id",
                                "The selected payment method does not exist."
                            );
                        } elseif ($method->method_name !== $pm['method_name']) {
                            $validator->errors()->add(
                                "company.customers.$custIndex.services.$serviceIndex.payment.payment_method",
                                "The id and method name of the payment method do not match."
                            );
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
