<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $project = $this->route('project');

        return $company instanceof Company
            && $project instanceof Project
            && $project->company_id === $company->id;
    }

    public function rules(): array
    {
        $company = $this->route('company');
        $project = $this->route('project');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:200',
            ],

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('projects', 'code')
                    ->where('company_id', $company->id)
                    ->ignore($project->id),
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'project_type' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'client_name' => [
                'sometimes',
                'nullable',
                'string',
                'max:200',
            ],

            'location' => [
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

            'currency' => [
                'sometimes',
                'required',
                'string',
                'size:3',
                'alpha',
            ],

            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in([
                    'draft',
                    'active',
                    'completed',
                    'on-hold',
                    'cancelled',
                ]),
            ],

            'start_date' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'expected_end_date' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'actual_end_date' => [
                'sometimes',
                'nullable',
                'date',
            ],
        ];
    }
}