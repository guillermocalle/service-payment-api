<?php

namespace App\Http\Requests;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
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
            //'full_name' => ['string', 'max:100', Rule::unique('customers', 'full_name')->ignore($this->route('customer'))],
            'full_name' => ['string', 'max:100'],
            'phone' => ['string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/'],
            //'phone' => ['string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/', Rule::unique('customers', 'phone')->ignore($this->route('customer'))],
            'monthly_due_date' => ['date', 'date_format:Y-m-d'],
            'services' => ['required', 'array'],
            'services.*.id' => ['integer', Rule::exists('services', 'id')],
            'services.*.name' => ['string'],
            'services.*.price' => ['numeric', 'gt:0'],
            'services.*.coin.id' => ['integer', Rule::exists('coins', 'id')],
            'services.*.coin.name' => ['string'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new HttpResponseException(
            ApiResponse::error('Validation error.', 422, $validator->errors()->all())
        );
    }

}
