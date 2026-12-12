<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class RevokeProjectInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $project = $this->route('project');

        return $company instanceof Company
            && $project instanceof Project
            && $project->company_id === $company->id
            && $this->user()?->can('revokeInvitations', $project);
    }

    public function rules(): array
    {
        return [];
    }
}