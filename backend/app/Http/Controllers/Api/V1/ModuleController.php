<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\ModuleAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function __construct(
        private ModuleAccessService $moduleAccessService
    ) {}

    /**
     * Return modules accessible to the authenticated user
     * within the currently selected ICEP context.
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->attributes->get('icep_company');
        $project = $request->attributes->get('icep_project');

        if (!$company) {
            return response()->json([
                'message' => 'Select a company to view available modules.',
            ], 422);
        }

        $modules = $this->moduleAccessService->accessibleModules(
            $request->user(),
            $company,
            $project
        );

        return response()->json([
            'data' => [
                'modules' => array_values($modules),
                'context' => [
                    'company_id' => $company->id,
                    'project_id' => $project?->id,
                ],
            ],
        ]);
    }
}