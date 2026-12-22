<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreProjectInitiationRequest;
use App\Services\ProjectInitiation\ProjectInitiationSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PublicProjectInitiationController extends Controller
{
    /**
     * Submit a construction project request to selected companies.
     */
    public function store(
        StoreProjectInitiationRequest $request,
        ProjectInitiationSubmissionService $submissionService
    ): JsonResponse {
        // Resolve an authenticated Sanctum user when available.
        // Guests are also allowed to submit requests.
        $user = Auth::guard('sanctum')->user();

        $group = $submissionService->submit(
            $user,
            $request->validated(),
            $request->validated()['company_ids']
        );

        return response()->json([
            'message' => 'Project request submitted successfully.',
            'data' => [
                'submission_group_id' => $group->id,

                'submissions' => $group->initiations->map(
                    function ($initiation) {
                        return [
                            'reference_number' => $initiation->reference_number,
                            'company' => [
                                'id' => $initiation->company->id,
                                'name' => $initiation->company->name,
                            ],
                            'status' => $initiation->status,
                        ];
                    }
                )->values(),
            ],
        ], 201);
    }
}