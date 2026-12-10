<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    /**
     * Return the validated company and project context.
     */
    public function show(Request $request): JsonResponse
    {
        $company = $request->attributes->get('icep_company');
        $project = $request->attributes->get('icep_project');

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