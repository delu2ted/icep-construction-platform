<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListProjectMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $project = $this->route('project');

        return $company instanceof Company
            && $project instanceof Project
            && $project->company_id === $company->id
            && $this->user()?->can('viewMembers', $project);
    }

    public function rules(): array
    {
        return [
            'status' => [
                'sometimes',
                'string',
                Rule::in(['active', 'pending', 'suspended']),
            ],

            'search' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}