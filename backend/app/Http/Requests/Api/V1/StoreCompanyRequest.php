<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'legal_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
            ],

            'registration_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'country_code' => [
                'required',
                'string',
                'size:2',
                'alpha',
            ],

            'default_currency' => [
                'nullable',
                'string',
                'size:3',
                'alpha',
            ],

            'timezone' => [
                'nullable',
                'timezone',
            ],

            'contact_email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'website' => [
                'nullable',
                'url',
                'max:255',
            ],
        ];
    }
}