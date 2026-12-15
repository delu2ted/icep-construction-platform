<?php

namespace App\Services\Context;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Support\Str;

class IcepContextResolver
{
    /**
     * Resolve and validate the selected company and project.
     *
     * @return array{
     *     company: Company|null,
     *     project: Project|null
     * }
     */
    public function resolve(
        User $user,
        ?string $companyId = null,
        ?string $projectId = null
    ): array {
        $company = null;
        $project = null;

        // A project cannot be selected without a company.
        if ($projectId && !$companyId) {
            abort(422, 'Company context is required when selecting a project.');
        }

        // Validate and resolve the company.
        if ($companyId) {
            if (!Str::isUuid($companyId)) {
                abort(404, 'Company not found.');
            }

            $company = Company::query()->find($companyId);

            if (!$company) {
                abort(404, 'Company not found.');
            }

            if ($company->status !== 'active') {
                abort(403, 'This company is not active.');
            }

            $hasCompanyMembership = CompanyMembership::query()
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('membership_status', 'active')
                ->exists();

            if (!$hasCompanyMembership) {
                abort(403, 'You do not have access to this company.');
            }
        }

        // Validate and resolve the project.
        if ($projectId) {
            if (!Str::isUuid($projectId)) {
                abort(404, 'Project not found.');
            }

            $project = Project::query()
                ->where('company_id', $company->id)
                ->find($projectId);

            if (!$project) {
                abort(404, 'Project not found in the selected company.');
            }

            if ($project->archived_at !== null) {
                abort(403, 'Archived projects cannot be selected as active context.');
            }

            $hasProjectMembership = ProjectMembership::query()
                ->where('project_id', $project->id)
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('membership_status', 'active')
                ->whereHas('companyMembership', function ($query) {
                    $query->where('membership_status', 'active');
                })
                ->exists();

            if (!$hasProjectMembership) {
                abort(403, 'You do not have access to this project.');
            }
        }

        return [
            'company' => $company,
            'project' => $project,
        ];
    }
}