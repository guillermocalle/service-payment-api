<?php

namespace App\Http\Requests;

use App\Http\Responses\ApiResponse;
use App\Models\PaymentState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAnnualPaymentMonthRequest extends FormRequest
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

            'customer.id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'customer.full_name' => ['required', 'string'],
            'customer.phone' => ['required', 'string'],
            'customer.monthly_due_date' => ['required', 'date'],

            'service.id' => ['required', 'integer', Rule::exists('services', 'id')],
            'service.name' => ['required', 'string'],
            'service.price' => ['required', 'numeric', 'gt:0'],
            'service.coin' => ['required', 'array'],
            'service.coin.id' => ['required', 'integer', Rule::exists('coins', 'id')],
            'service.coin.name' => ['required', 'string'],

            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_type' => ['required', Rule::in(['annual'])],

            'payment_period.month' => ['required', 'integer', 'between:1,12'],
            'payment_period.year' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 2)],

            'payment_method.id' => ['required', 'integer', Rule::exists('payment_methods', 'id')],
            'payment_method.method_name' => ['required', 'string'],

            'payment_state.id' => ['required', 'integer', Rule::exists('payment_states', 'id')],
            'payment_state.state_name' => ['required', 'string'],
        ];
    }

    protected function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {

            $pm = $this->input('payment_method');
            if (isset($pm['id'], $pm['method_name'])) {
                $valid = \App\Models\PaymentMethod::where('id', $pm['id'])
                    ->where('method_name', $pm['method_name'])
                    ->exists();
                if (! $valid) {
                    $validator->errors()->add('payment_method', 'The id and payment method name do not match.');
                }
            }

            $ps = $this->input('payment_state');
            if (isset($ps['id'], $ps['state_name'])) {
                $state = PaymentState::find($ps['id']);

                if (! $state) {
                    $validator->errors()->add('payment_state', 'The selected payment state does not exist.');
                } elseif ($state->state_name !== $ps['state_name']) {
                    $validator->errors()->add('payment_state', 'The id and payment state name do not match.');
                } else {
                    $allowedIds = PaymentState::whereIn('state_name', ['Paid'])->pluck('id')->toArray();
                    if (! in_array($ps['id'], $allowedIds)) {
                        $validator->errors()->add('payment_state', 'Only the Paid status is valid to create or update a payment.');
                    }
                }
            }
        });

        $validator->after(function ($validator) {
            $service = $this->input('service');
            $amount  = $this->input('amount');
            $paymentType = $this->input('payment_type');

            if ($paymentType === 'annual' && $service && isset($service['price'])) {
                $expected = $service['price'] * 12;
                if (bccomp((string) $amount, (string) $expected, 2) !== 0) {
                    $validator->errors()->add('amount', "invalid_annual_payment_amount");
                }
            }
        });

    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new HttpResponseException(
            ApiResponse::error('Validation error.', 422, $validator->errors()->all())
        );
    }

}
