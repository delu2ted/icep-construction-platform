<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            'data' => $companies->map(function ($company) use ($request) {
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
}