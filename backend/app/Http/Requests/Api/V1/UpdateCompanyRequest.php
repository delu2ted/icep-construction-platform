<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'legal_name' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'registration_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'country_code' => [
                'sometimes',
                'required',
                'string',
                'size:2',
                'alpha',
            ],

            'default_currency' => [
                'sometimes',
                'required',
                'string',
                'size:3',
                'alpha',
            ],

            'timezone' => [
                'sometimes',
                'required',
                'timezone',
            ],

            'contact_email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],

            'website' => [
                'sometimes',
                'nullable',
                'url',
                'max:255',
            ],
        ];
    }
}