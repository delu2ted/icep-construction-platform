<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCompanyMemberRequest;
use App\Models\Company;
use App\Services\Company\CompanyInvitationService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Api\V1\ListCompanyMembersRequest;

class CompanyMemberController extends Controller
{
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
}