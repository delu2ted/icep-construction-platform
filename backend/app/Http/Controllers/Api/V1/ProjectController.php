<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * List projects where the authenticated user
     * has an active project membership.
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $projects = $company->projects()
            ->where('status', '!=', 'deleted')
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
}