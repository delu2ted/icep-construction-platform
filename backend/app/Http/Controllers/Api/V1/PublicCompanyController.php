<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCompanyController extends Controller
{
    /**
     * List companies accepting public client project requests.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $companies = Company::query()
            ->where('status', 'active')
            ->where('accepts_client_project_requests', true)

            ->when(
                !empty($validated['search']),
                function ($query) use ($validated) {
                    $query->where(
                        'name',
                        'ILIKE',
                        '%' . $validated['search'] . '%'
                    );
                }
            )

            ->when(
                !empty($validated['country_code']),
                function ($query) use ($validated) {
                    $query->where(
                        'country_code',
                        strtoupper($validated['country_code'])
                    );
                }
            )

            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'data' => $companies->getCollection()->map(function ($company) {
                return [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                    'country_code' => $company->country_code,
                    'website' => $company->website,
                ];
            })->values(),

            'meta' => [
                'current_page' => $companies->currentPage(),
                'last_page' => $companies->lastPage(),
                'per_page' => $companies->perPage(),
                'total' => $companies->total(),
            ],
        ]);
    }
}
