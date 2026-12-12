<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('company') instanceof Company;
    }

    public function rules(): array
    {
        $company = $this->route('company');

        return [
            'name' => [
                'required',
                'string',
                'max:200',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('projects', 'code')
                    ->where('company_id', $company->id),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'project_type' => [
                'nullable',
                'string',
                'max:100',
            ],

            'client_name' => [
                'nullable',
                'string',
                'max:200',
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
                'alpha',
            ],

            'currency' => [
                'nullable',
                'string',
                'size:3',
                'alpha',
            ],

            'status' => [
                'sometimes',
                'string',
                Rule::in(['draft', 'active', 'completed', 'on-hold', 'cancelled']),
            ],

            'start_date' => [
                'nullable',
                'date',
            ],

            'expected_end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'actual_end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
        ];
    }
}