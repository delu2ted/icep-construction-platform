<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCompanyMemberRequest;
use App\Models\Company;
use App\Services\Company\CompanyInvitationService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Api\V1\ListCompanyMembersRequest;
use App\Http\Requests\Api\V1\RevokeCompanyInvitationRequest;
use App\Http\Requests\Api\V1\UpdateCompanyMemberRolesRequest;
use App\Services\Company\CompanyMemberRoleService;
use App\Http\Requests\Api\V1\SuspendCompanyMemberRequest;
use App\Http\Requests\Api\V1\ReactivateCompanyMemberRequest;
use App\Services\Company\CompanyMemberStatusService;
use App\Http\Requests\Api\V1\RemoveCompanyMemberRequest;
use App\Services\Company\CompanyMemberRemovalService;

class CompanyMemberController extends Controller
{
    public function index(
        ListCompanyMembersRequest $request,
        Company $company
    ): JsonResponse {
        $query = $company->memberships()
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
            $search = mb_strtolower($request->validated('search'));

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
    /**
     * Invite an existing user to join a company.
     */
    public function store(
        StoreCompanyMemberRequest $request,
        Company $company,
        CompanyInvitationService $invitationService
    ): JsonResponse {

        $membership = $invitationService->invite(
            $request->user(),
            $company,
            $request->validated()
        );

        return response()->json([
            'message' => 'Company invitation created successfully.',
            'data' => [
                'id' => $membership->id,
                'company_id' => $membership->company_id,
                'user' => [
                    'id' => $membership->user->id,
                    'name' => $membership->user->name,
                    'email' => $membership->user->email,
                ],
                'membership_status' => $membership->membership_status,
                'invited_by' => $membership->invited_by,
                'invited_at' => $membership->invited_at,
                'roles' => $membership->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'slug' => $role->slug,
                    ];
                }),
            ],
        ], 201);
    }

    public function accept(
        \Illuminate\Http\Request $request,
        Company $company,
        string $membership,
        CompanyInvitationService $invitationService
    ): JsonResponse {
        $acceptedMembership = $invitationService->accept(
            $request->user(),
            $company,
            $membership
        );

        return response()->json([
            'message' => 'Company invitation accepted successfully.',
            'data' => [
                'id' => $acceptedMembership->id,
                'company_id' => $acceptedMembership->company_id,
                'membership_status' => $acceptedMembership->membership_status,
                'joined_at' => $acceptedMembership->joined_at,
            ],
        ]);
    }
    
    public function revokeInvitation(
        RevokeCompanyInvitationRequest $request,
        Company $company,
        string $membership,
        CompanyInvitationService $invitationService
    ): JsonResponse {
        $invitationService->revoke($company, $membership);

        return response()->json([
            'message' => 'Company invitation revoked successfully.',
        ]);
    }

    /**
     * Update the roles assigned to a company member.
     */
    public function updateRoles(
        UpdateCompanyMemberRolesRequest $request,
        Company $company,
        string $membership,
        CompanyMemberRoleService $roleService
    ): JsonResponse {
        $updatedMembership = $roleService->updateRoles(
            $company,
            $membership,
            $request->validated('role_ids')
        );

        return response()->json([
            'message' => 'Company member roles updated successfully.',
            'data' => [
                'membership_id' => $updatedMembership->id,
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
     * Suspend an active company member.
     */
    public function suspend(
        SuspendCompanyMemberRequest $request,
        Company $company,
        string $membership,
        CompanyMemberStatusService $statusService
    ): JsonResponse {
        $suspendedMembership = $statusService->suspend(
            $company,
            $membership
        );

        return response()->json([
            'message' => 'Company member suspended successfully.',
            'data' => [
                'membership_id' => $suspendedMembership->id,
                'company_id' => $suspendedMembership->company_id,
                'membership_status' => $suspendedMembership->membership_status,
            ],
        ]);
    }

    /**
     * Reactivate a suspended company member.
     */
    public function reactivate(
        ReactivateCompanyMemberRequest $request,
        Company $company,
        string $membership,
        CompanyMemberStatusService $statusService
    ): JsonResponse {
        $reactivatedMembership = $statusService->reactivate(
            $company,
            $membership
        );

        return response()->json([
            'message' => 'Company member reactivated successfully.',
            'data' => [
                'membership_id' => $reactivatedMembership->id,
                'company_id' => $reactivatedMembership->company_id,
                'membership_status' => $reactivatedMembership->membership_status,
            ],
        ]);
    }

    /**
     * Permanently remove a company member.
     */
    public function destroy(
        RemoveCompanyMemberRequest $request,
        Company $company,
        string $membership,
        CompanyMemberRemovalService $removalService
    ): JsonResponse {
        $removalService->remove(
            $company,
            $membership
        );

        return response()->json([
            'message' => 'Company member permanently removed successfully.',
        ]);
    }
    
}