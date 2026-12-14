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
use App\Http\Requests\Api\V1\StoreProjectMemberRequest;
use App\Services\ProjectInvitationService;
use App\Http\Requests\Api\V1\RevokeProjectInvitationRequest;
use App\Http\Requests\Api\V1\UpdateProjectMemberRolesRequest;
use App\Services\Project\ProjectMemberRoleService;
use App\Http\Requests\Api\V1\SuspendProjectMemberRequest;
use App\Http\Requests\Api\V1\ReactivateProjectMemberRequest;
use App\Services\Project\ProjectMemberStatusService;
use App\Http\Requests\Api\V1\UpdateProjectRequest;
use App\Http\Requests\Api\V1\UpdateProjectStatusRequest;
use App\Services\Project\ProjectStatusService;
use App\Services\Project\ProjectArchivingService;


class ProjectController extends Controller
{
    /**
     * List projects where the authenticated user
     * has an active project membership.
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $projects = $company->projects()
            ->whereNull('archived_at')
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

    /**
     * Update project information.
     */
    public function update(
        UpdateProjectRequest $request,
        Company $company,
        Project $project
    ): JsonResponse {
        $this->authorize('update', $project);

        $project->update($request->validated());

        return response()->json([
            'message' => 'Project updated successfully.',
            'data' => [
                'id' => $project->id,
                'company_id' => $project->company_id,
                'created_by' => $project->created_by,
                'name' => $project->name,
                'code' => $project->code,
                'description' => $project->description,
                'project_type' => $project->project_type,
                'client_name' => $project->client_name,
                'location' => $project->location,
                'country_code' => $project->country_code,
                'currency' => $project->currency,
                'status' => $project->status,
                'start_date' => $project->start_date,
                'expected_end_date' => $project->expected_end_date,
                'actual_end_date' => $project->actual_end_date,
                'updated_at' => $project->updated_at,
            ],
        ]);
    }

    /**
     * Change the project lifecycle status.
     */
    public function changeStatus(
        UpdateProjectStatusRequest $request,
        Company $company,
        Project $project,
        ProjectStatusService $statusService
    ): JsonResponse {
        $newStatus = $request->validated('status');
        $previousStatus = $project->status;

        // Every status change requires the update-status permission.
        $this->authorize('updateStatus', $project);

        // Reopening a completed project requires additional permission.
        if ($project->status === 'completed' && $newStatus === 'active') {
            $this->authorize('reopen', $project);
        }

        $updatedProject = $statusService->changeStatus(
            $project,
            $newStatus
        );

        return response()->json([
            'message' => 'Project status updated successfully.',
            'data' => [
                'id' => $updatedProject->id,
                'name' => $updatedProject->name,
                'code' => $updatedProject->code,
                'previous_status' => $previousStatus,
                'status' => $updatedProject->status,
                'actual_end_date' => $updatedProject->actual_end_date,
                'updated_at' => $updatedProject->updated_at,
            ],
        ]);
    }

    /**
     * Archive a completed or cancelled project.
     */
    public function archive(
        Request $request,
        Company $company,
        Project $project,
        ProjectArchivingService $archivingService
    ): JsonResponse {
        $this->authorize('archive', $project);

        $archivedProject = $archivingService->archive(
            $project,
            $request->user()
        );

        return response()->json([
            'message' => 'Project archived successfully.',
            'data' => [
                'id' => $archivedProject->id,
                'name' => $archivedProject->name,
                'code' => $archivedProject->code,
                'status' => $archivedProject->status,
                'archived_at' => $archivedProject->archived_at,
                'archived_by' => $archivedProject->archived_by,
            ],
        ]);
    }

    /**
     * Restore an archived project.
     */
    public function restore(
        Company $company,
        Project $project,
        ProjectArchivingService $archivingService
    ): JsonResponse {
        $this->authorize('restore', $project);

        $restoredProject = $archivingService->restore($project);

        return response()->json([
            'message' => 'Project restored successfully.',
            'data' => [
                'id' => $restoredProject->id,
                'name' => $restoredProject->name,
                'code' => $restoredProject->code,
                'status' => $restoredProject->status,
                'archived_at' => $restoredProject->archived_at,
                'archived_by' => $restoredProject->archived_by,
            ],
        ]);
    }

    /**
     * List members of a project.
     */
    public function members(
        ListProjectMembersRequest $request,
        Company $company,
        Project $project
    ): JsonResponse {
        $this->authorize('viewMembers', $project);

        $query = $project->memberships()
            ->where('company_id', $company->id)
            ->with([
                'user:id,name,email',
                'inviter:id,name,email',
                'roles:id,name,slug',
            ])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where(
                'membership_status',
                $request->validated('status')
            );
        }

        if ($request->filled('search')) {
            $search = mb_strtolower(
                $request->validated('search')
            );

            $query->whereHas('user', function ($userQuery) use ($search) {
                $userQuery->whereRaw(
                    'LOWER(name) LIKE ?',
                    ["%{$search}%"]
                )->orWhereRaw(
                    'LOWER(email) LIKE ?',
                    ["%{$search}%"]
                );
            });
        }

        $members = $query->paginate(
            $request->validated('per_page', 15)
        );

        return response()->json([
            'data' => $members->getCollection()->map(function ($membership) {
                return [
                    'id' => $membership->id,
                    'membership_status' => $membership->membership_status,
                    'invited_at' => $membership->invited_at,
                    'joined_at' => $membership->joined_at,

                    'user' => [
                        'id' => $membership->user->id,
                        'name' => $membership->user->name,
                        'email' => $membership->user->email,
                    ],

                    'inviter' => $membership->inviter ? [
                        'id' => $membership->inviter->id,
                        'name' => $membership->inviter->name,
                        'email' => $membership->inviter->email,
                    ] : null,

                    'roles' => $membership->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name,
                            'slug' => $role->slug,
                        ];
                    })->values(),
                ];
            })->values(),

            'meta' => [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'per_page' => $members->perPage(),
                'total' => $members->total(),
            ],
        ]);
    }

    public function inviteMember(
        StoreProjectMemberRequest $request,
        Company $company,
        Project $project,
        ProjectInvitationService $invitationService
    ): JsonResponse {
        $membership = $invitationService->invite(
            $request->user(),
            $company,
            $project,
            $request->validated()
        );

        return response()->json([
            'message' => 'Project member invitation sent successfully.',
            'data' => [
                'id' => $membership->id,
                'membership_status' => $membership->membership_status,
                'invited_at' => $membership->invited_at,
                'user' => $membership->user,
                'inviter' => $membership->inviter,
                'roles' => $membership->roles,
            ],
        ], 201);
    }

    public function acceptInvitation(
        Request $request,
        Company $company,
        Project $project,
        string $membership,
        ProjectInvitationService $invitationService
    ): JsonResponse {
        $acceptedMembership = $invitationService->accept(
            $request->user(),
            $company,
            $project,
            $membership
        );

        return response()->json([
            'message' => 'Project invitation accepted successfully.',
            'data' => [
                'id' => $acceptedMembership->id,
                'project_id' => $acceptedMembership->project_id,
                'company_id' => $acceptedMembership->company_id,
                'membership_status' => $acceptedMembership->membership_status,
                'joined_at' => $acceptedMembership->joined_at,
            ],
        ]);
    }

    public function revokeInvitation(
        RevokeProjectInvitationRequest $request,
        Company $company,
        Project $project,
        string $membership,
        ProjectInvitationService $invitationService
    ): JsonResponse {
        $invitationService->revoke(
            $company,
            $project,
            $membership
        );

        return response()->json([
            'message' => 'Project invitation revoked successfully.',
        ]);
    }

    /**
     * Update the roles assigned to a project member.
     */
    public function updateMemberRoles(
        UpdateProjectMemberRolesRequest $request,
        Company $company,
        Project $project,
        string $membership,
        ProjectMemberRoleService $roleService
    ): JsonResponse {
        $updatedMembership = $roleService->updateRoles(
            $company,
            $project,
            $membership,
            $request->validated('role_ids')
        );

        return response()->json([
            'message' => 'Project member roles updated successfully.',
            'data' => [
                'membership_id' => $updatedMembership->id,
                'project_id' => $updatedMembership->project_id,
                'company_id' => $updatedMembership->company_id,
                'roles' => $updatedMembership->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'slug' => $role->slug,
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Suspend an active project member.
     */
    public function suspendMember(
        SuspendProjectMemberRequest $request,
        Company $company,
        Project $project,
        string $membership,
        ProjectMemberStatusService $statusService
    ): JsonResponse {
        $suspendedMembership = $statusService->suspend(
            $company,
            $project,
            $membership
        );

        return response()->json([
            'message' => 'Project member suspended successfully.',
            'data' => [
                'membership_id' => $suspendedMembership->id,
                'project_id' => $suspendedMembership->project_id,
                'company_id' => $suspendedMembership->company_id,
                'membership_status' => $suspendedMembership->membership_status,
            ],
        ]);
    }

    /**
     * Reactivate a suspended project member.
     */
    public function reactivateMember(
        ReactivateProjectMemberRequest $request,
        Company $company,
        Project $project,
        string $membership,
        ProjectMemberStatusService $statusService
    ): JsonResponse {
        $reactivatedMembership = $statusService->reactivate(
            $company,
            $project,
            $membership
        );

        return response()->json([
            'message' => 'Project member reactivated successfully.',
            'data' => [
                'membership_id' => $reactivatedMembership->id,
                'project_id' => $reactivatedMembership->project_id,
                'company_id' => $reactivatedMembership->company_id,
                'membership_status' => $reactivatedMembership->membership_status,
            ],
        ]);
    }

}