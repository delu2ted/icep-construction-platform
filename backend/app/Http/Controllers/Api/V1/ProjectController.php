<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreProjectRequest;
use App\Models\Company;
use App\Models\Project;
use App\Services\Project\ProjectSetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\Api\V1\ListProjectMembersRequest;

class ProjectController extends Controller
{
    /**
     * List projects where the authenticated user
     * has an active project membership.
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $projects = $company->projects()
            ->whereHas('memberships', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                    ->where('membership_status', 'active')
                    ->whereHas('companyMembership', function ($membershipQuery) {
                        $membershipQuery->where('membership_status', 'active');
                    });
            })
            ->orderBy('name')
            ->get([
                'id',
                'company_id',
                'name',
                'code',
                'project_type',
                'location',
                'status',
                'start_date',
                'expected_end_date',
                'actual_end_date',
            ]);

        return response()->json([
            'data' => $projects,
        ]);
    }

    /**
     * Create a project and assign its creator as administrator.
     */
    public function store(
        StoreProjectRequest $request,
        Company $company,
        ProjectSetupService $projectSetupService
    ): JsonResponse {

        $this->authorize('create', [Project::class, $company]);

        $project = $projectSetupService->createProject(
            $request->user(),
            $company,
            $request->validated()
        );

        return response()->json([
            'message' => 'Project created successfully.',
            'data' => [
                'id' => $project->id,
                'company_id' => $project->company_id,
                'created_by' => $project->created_by,
                'name' => $project->name,
                'code' => $project->code,
                'project_type' => $project->project_type,
                'location' => $project->location,
                'country_code' => $project->country_code,
                'currency' => $project->currency,
                'status' => $project->status,
                'start_date' => $project->start_date,
                'expected_end_date' => $project->expected_end_date,
                'membership_status' => 'active',
                'role' => 'project-administrator',
            ],
        ], 201);
    }
}