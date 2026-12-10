<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;

class ResolveIcepContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        $companyId = $request->header('X-ICEP-Company-ID');
        $projectId = $request->header('X-ICEP-Project-ID');

        $company = null;
        $project = null;

        // A project cannot be selected without a company.
        if ($projectId && !$companyId) {
            abort(422, 'Company context is required when selecting a project.');
        }

        // Resolve and validate company context.
        if ($companyId) {
            if (! Str::isUuid($companyId)) {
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

        // Resolve and validate project context.
        if ($projectId) {
            if (! Str::isUuid($projectId)) {
                abort(404, 'Project not found in the selected company.');
            }

            $project = Project::query()
                ->where('company_id', $company->id)
                ->find($projectId);

            if (!$project) {
                abort(404, 'Project not found in the selected company.');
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

        // Attach validated context to the current request.
        $request->attributes->set('icep_company', $company);
        $request->attributes->set('icep_project', $project);

        return $next($request);
    }
}