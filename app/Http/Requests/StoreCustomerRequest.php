<?php

namespace App\Http\Requests;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;


class StoreCustomerRequest extends FormRequest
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
            //'full_name' => ['required', 'string', 'max:255'],
            'full_name' => ['required', 'string', 'max:100', 'unique:customers,full_name'],
            'phone' => ['required', 'string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/'],
            'monthly_due_date' => ['required', 'date', 'date_format:Y-m-d'],

            'services' => ['required', 'array'],
            'services.*.id' => ['integer', Rule::exists('services', 'id')],
            'services.*.name' => ['string'],
            'services.*.price' => ['numeric', 'gt:0'],
            'services.*.coin.id' => ['integer', Rule::exists('coins', 'id')],
            'services.*.coin.name' => ['string'],
        ];
    }

    protected function withValidator(\Illuminate\Validation\Validator $validator)
    {
        $validator->after(function ($validator) {
            $companyId = $this->input('company.id');
            $fullName = $this->input('full_name');

            if ($companyId && $fullName) {
                $normalizedName = preg_replace('/\s+/', ' ', strtolower(trim($fullName)));

                $exists = \App\Models\Customer::whereHas('companies', function ($q) use ($companyId) {
                    $q->where('companies.id', $companyId);
                })
                    ->get()
                    ->contains(function ($customer) use ($normalizedName) {
                        $dbName = preg_replace('/\s+/', ' ', strtolower(trim($customer->full_name)));
                        return $dbName === $normalizedName;
                    });

                if ($exists) {
                    $validator->errors()->add(
                        'full_name',
                        "The customer '{$fullName}' already exists in this company."
                    );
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
