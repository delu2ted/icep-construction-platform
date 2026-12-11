<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Context\IcepContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    public function __construct(
        private IcepContextResolver $contextResolver
    ) {}

    /**
     * Retrieve the currently validated context.
     */
    public function show(Request $request): JsonResponse
    {
        $company = $request->attributes->get('icep_company');
        $project = $request->attributes->get('icep_project');

        return $this->contextResponse($company, $project);
    }

    /**
     * Validate and select a company.
     */
    public function selectCompany(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'uuid'],
        ]);

        $context = $this->contextResolver->resolve(
            $request->user(),
            $validated['company_id']
        );

        return $this->contextResponse(
            $context['company'],
            null
        );
    }

    /**
     * Validate and select a project within a company.
     */
    public function selectProject(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'uuid'],
            'project_id' => ['required', 'uuid'],
        ]);

        $context = $this->contextResolver->resolve(
            $request->user(),
            $validated['company_id'],
            $validated['project_id']
        );

        return $this->contextResponse(
            $context['company'],
            $context['project']
        );
    }

    /**
     * Format the context response.
     */
    private function contextResponse($company, $project): JsonResponse
    {
        return response()->json([
            'data' => [
                'company' => $company ? [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                    'country_code' => $company->country_code,
                    'currency' => $company->default_currency,
                    'timezone' => $company->timezone,
                ] : null,

                'project' => $project ? [
                    'id' => $project->id,
                    'name' => $project->name,
                    'code' => $project->code,
                    'project_type' => $project->project_type,
                    'location' => $project->location,
                    'status' => $project->status,
                ] : null,
            ],
        ]);
    }
}