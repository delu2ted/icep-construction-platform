<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');

        return $company instanceof Company
            && $this->user()?->can('inviteMembers', $company);
    }

    public function rules(): array
    {
        $company = $this->route('company');

        return [
            'email' => [
                'required',
                'email',
                'exists:users,email',
            ],

            'role_id' => [
                'required',
                'uuid',
                Rule::exists('roles', 'id')
                    ->where('company_id', $company->id)
                    ->where('scope', 'company')
                    ->whereNull('project_id')
                    ->where('is_active', true),
            ],
        ];
    }
}