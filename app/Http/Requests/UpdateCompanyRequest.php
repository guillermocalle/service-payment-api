<?php

namespace App\Http\Requests;

use App\Http\Responses\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', Rule::unique('companies', 'name')->ignore($this->route('company'))],
            'phone' => ['required', 'string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/', Rule::unique('companies', 'phone')->ignore($this->route('company'))],
            'address' => ['required', 'string'],
            'customers' => ['required', 'array'],
            'customers.*.id' => ['integer', Rule::exists('customers', 'id')],
            'customers.*.full_name' => ['required', 'string', 'min:1', 'max:255', 'regex:/^(?!\s*$).+/'],

            'customers.*.phone' => ['string', 'regex:/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/'],
            'customers.*.monthly_due_date' => ['date', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'customers.*.full_name.required' => 'The full name is required.',

        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            ApiResponse::error('Validation error.', 422, $validator->errors()->all())
        );
    }

}
