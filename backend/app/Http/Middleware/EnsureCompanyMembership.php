<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\CompanyMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyMembership
{
    /**
     * Ensure the authenticated user belongs to the requested company.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Get the authenticated user.
        $user = $request->user();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        // 2. Get the company from the route.
        $companyParameter = $request->route('company');

        if (!$companyParameter) {
            abort(404, 'Company not specified.');
        }

        // 3. Resolve the company.
        // Supports both Laravel route model binding and UUID parameters.
        $company = $companyParameter instanceof Company
            ? $companyParameter
            : Company::query()->find($companyParameter);

        if (!$company || $company->trashed()) {
            abort(404, 'Company not found.');
        }

        // 4. Ensure the company is active.
        if ($company->status !== 'active') {
            abort(403, 'This company is not active.');
        }

        // 5. Check for an active company membership.
        $hasActiveMembership = CompanyMembership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('membership_status', 'active')
            ->exists();

        if (!$hasActiveMembership) {
            abort(403, 'You do not have access to this company.');
        }

        // 6. Allow the request to continue.
        return $next($request);
    }
}