<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProjectInitiationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_name' => [
                'required',
                'string',
                'max:200',
            ],

            'client_email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'client_phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'project_type' => [
                'required',
                'string',
                'max:100',
            ],

            'project_description' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'location' => [
                'nullable',
                'string',
                'max:255',
            ],

            'country_code' => [
                'nullable',
                'string',
                'size:2',
            ],

            'company_ids' => [
                'required',
                'array',
                'min:1',
                'max:20',
            ],

            'company_ids.*' => [
                'required',
                'uuid',
                'distinct',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    empty($this->input('client_email')) &&
                    empty($this->input('client_phone'))
                ) {
                    $validator->errors()->add(
                        'client_email',
                        'Provide either an email address or a phone number so the company can contact you.'
                    );
                }
            },
        ];
    }
}
