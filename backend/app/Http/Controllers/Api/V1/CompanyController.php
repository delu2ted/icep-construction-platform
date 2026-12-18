<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCompanyRequest;
use App\Models\Company;
use App\Services\Company\CompanySetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\Api\V1\UpdateCompanyRequest;
use Illuminate\Support\Facades\Validator;


class CompanyController extends Controller
{
    /**
     * List companies where the authenticated user
     * has an active membership.
     */
    public function index(Request $request): JsonResponse
    {
        $companies = Company::query()
            ->where('status', 'active')
            ->whereHas('memberships', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                    ->where('membership_status', 'active');
            })
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'country_code',
                'default_currency',
                'timezone',
                'status',
            ]);

        return response()->json([
            'data' => $companies->map(function ($company) {
                return [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                    'country_code' => $company->country_code,
                    'currency' => $company->default_currency,
                    'timezone' => $company->timezone,
                    'status' => $company->status,
                    'membership_status' => 'active',
                ];
            }),
        ]);
    }

    /**
     * Create a company and assign its creator as owner.
     */
    public function store(
        StoreCompanyRequest $request,
        CompanySetupService $companySetupService
    ): JsonResponse {
        // Validate the idempotency key supplied by the client.
        $validated = Validator::make(
            ['key' => $request->header('Idempotency-Key')],
            ['key' => ['required', 'uuid']]
        )->validate();

        $company = $companySetupService->createCompanyIdempotently(
            $request->user(),
            $request->validated(),
            $validated['key']
        );

        return response()->json([
            'message' => 'Company created successfully.',
            'data' => [
                'id' => $company->id,
                'name' => $company->name,
                'legal_name' => $company->legal_name,
                'slug' => $company->slug,
                'registration_number' => $company->registration_number,
                'country_code' => $company->country_code,
                'default_currency' => $company->default_currency,
                'timezone' => $company->timezone,
                'contact_email' => $company->contact_email,
                'phone' => $company->phone,
                'website' => $company->website,
                'status' => $company->status,
                'membership_status' => 'active',
                'role' => 'company-owner',
            ],
        ], 201);
    }

    /**
     * Display company details.
     */
    public function show(Company $company): JsonResponse
    {
        $this->authorize('view', $company);

        return response()->json([
            'data' => [
                'id' => $company->id,
                'name' => $company->name,
                'legal_name' => $company->legal_name,
                'slug' => $company->slug,
                'registration_number' => $company->registration_number,
                'country_code' => $company->country_code,
                'default_currency' => $company->default_currency,
                'timezone' => $company->timezone,
                'contact_email' => $company->contact_email,
                'phone' => $company->phone,
                'website' => $company->website,
                'status' => $company->status,
                'created_at' => $company->created_at,
            ],
        ]);
    }

    /**
     * Update company details.
     */
    public function update(
        UpdateCompanyRequest $request,
        Company $company
    ): JsonResponse {
        $this->authorize('update', $company);

        $company->update($request->validated());

        return response()->json([
            'message' => 'Company updated successfully.',
            'data' => [
                'id' => $company->id,
                'name' => $company->name,
                'legal_name' => $company->legal_name,
                'slug' => $company->slug,
                'registration_number' => $company->registration_number,
                'country_code' => $company->country_code,
                'default_currency' => $company->default_currency,
                'timezone' => $company->timezone,
                'contact_email' => $company->contact_email,
                'phone' => $company->phone,
                'website' => $company->website,
                'status' => $company->status,
            ],
        ]);
    }
}