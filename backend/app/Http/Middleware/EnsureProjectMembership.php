<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProjectMembership
{
    /**
     * Ensure the authenticated user belongs to the requested project.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Get the authenticated user.
        $user = $request->user();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        // 2. Get the project from the route.
        $projectParameter = $request->route('project');

        if (!$projectParameter) {
            abort(404, 'Project not specified.');
        }

        // 3. Resolve the project.
        $project = $projectParameter instanceof Project
            ? $projectParameter
            : Project::query()->find($projectParameter);

        if (!$project || $project->trashed()) {
            abort(404, 'Project not found.');
        }

        // 4. Get the company from the route.
        $companyParameter = $request->route('company');

        if (!$companyParameter) {
            abort(404, 'Company not specified.');
        }

        $company = $companyParameter instanceof Company
            ? $companyParameter
            : Company::query()->find($companyParameter);

        if (!$company || $company->trashed()) {
            abort(404, 'Company not found.');
        }

        // 5. Ensure the project belongs to the requested company.
        if ($project->company_id !== $company->id) {
            abort(404, 'Project not found in this company.');
        }

        // 6. Ensure the company is active.
        if ($company->status !== 'active') {
            abort(403, 'This company is not active.');
        }

        // 7. Verify active company membership.
        $hasActiveCompanyMembership = CompanyMembership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('membership_status', 'active')
            ->exists();

        if (!$hasActiveCompanyMembership) {
            abort(403, 'You do not have access to this company.');
        }

        // 8. Verify active project membership and its associated
        // active company membership.
        $hasActiveProjectMembership = ProjectMembership::query()
            ->where('project_id', $project->id)
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('membership_status', 'active')
            ->whereHas('companyMembership', function ($query) use ($company, $user) {
                $query
                    ->where('company_id', $company->id)
                    ->where('user_id', $user->id)
                    ->where('membership_status', 'active');
            })
            ->exists();

        if (!$hasActiveProjectMembership) {
            abort(403, 'You do not have access to this project.');
        }

        return $next($request);
    }
}