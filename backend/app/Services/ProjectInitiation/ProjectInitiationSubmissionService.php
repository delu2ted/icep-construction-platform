<?php

namespace App\Services\ProjectInitiation;

use App\Models\Company;
use App\Models\ProjectInitiation;
use App\Models\ProjectInitiationGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectInitiationSubmissionService
{
    public function submit(
        ?User $user,
        array $data,
        array $companyIds
    ): ProjectInitiationGroup {

        return DB::transaction(function () use (
            $user,
            $data,
            $companyIds
        ) {
            $companyIds = array_values(array_unique($companyIds));

            if (empty($companyIds)) {
                throw ValidationException::withMessages([
                    'company_ids' => [
                        'Select at least one company to receive your request.',
                    ],
                ]);
            }

            // Only active companies accepting client requests are eligible.
            $companies = Company::query()
                ->whereIn('id', $companyIds)
                ->where('status', 'active')
                ->where('accepts_client_project_requests', true)
                ->get();

            if ($companies->count() !== count($companyIds)) {
                throw ValidationException::withMessages([
                    'company_ids' => [
                        'One or more selected companies cannot currently receive project requests.',
                    ],
                ]);
            }

            // Create the original client request.
            $group = ProjectInitiationGroup::create([
                'submitted_by' => $user?->id,
                'client_name' => $data['client_name'],
                'client_email' => $data['client_email'] ?? null,
                'client_phone' => $data['client_phone'] ?? null,
                'project_type' => $data['project_type'],
                'project_description' => $data['project_description'] ?? null,
                'location' => $data['location'] ?? null,
                'country_code' => $data['country_code'] ?? null,
            ]);

            // Create an independent initiation for each company.
            foreach ($companies as $company) {
                $group->initiations()->create([
                    'reference_number' => $this->generateReferenceNumber(),
                    'initiation_method' => ProjectInitiation::METHOD_ONLINE,
                    'submitted_by' => $user?->id,
                    'company_id' => $company->id,
                    'client_name' => $data['client_name'],
                    'client_email' => $data['client_email'] ?? null,
                    'client_phone' => $data['client_phone'] ?? null,
                    'project_type' => $data['project_type'],
                    'project_description' => $data['project_description'] ?? null,
                    'location' => $data['location'] ?? null,
                    'country_code' => $data['country_code'] ?? null,
                    'status' => ProjectInitiation::STATUS_SUBMITTED,
                ]);
            }

            return $group->load([
                'initiations.company',
            ]);
        });
    }

    /**
     * Generate a unique reference number for a company submission.
     */
    private function generateReferenceNumber(): string
    {
        do {
            $reference = 'REQ-' . now()->format('Ymd') . '-' .
                Str::upper(Str::random(8));
        } while (
            ProjectInitiation::where('reference_number', $reference)->exists()
        );

        return $reference;
    }
}