<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectMemberRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $project = $this->route('project');

        return $company instanceof Company
            && $project instanceof Project
            && $project->company_id === $company->id
            && $this->user()?->can('updateMemberRoles', $project);
    }

    public function rules(): array
    {
        $company = $this->route('company');
        $project = $this->route('project');

        return [
            'role_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'role_ids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('roles', 'id')->where(
                    function ($query) use ($company, $project) {
                        $query->where('company_id', $company->id)
                            ->where('project_id', $project->id)
                            ->where('scope', 'project')
                            ->where('is_active', true);
                    }
                ),
            ],
        ];
    }
}