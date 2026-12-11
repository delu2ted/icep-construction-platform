<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyMemberRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');

        return $company instanceof Company
            && $this->user()?->can('updateMemberRoles', $company);
    }

    public function rules(): array
    {
        $company = $this->route('company');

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
                    function ($query) use ($company) {
                        $query->where('company_id', $company->id)
                            ->where('scope', 'company')
                            ->whereNull('project_id')
                            ->where('is_active', true);
                    }
                ),
            ],
        ];
    }
}