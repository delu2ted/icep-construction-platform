<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\CompanyMembership;
use Illuminate\Support\Facades\DB;

class CompanyMemberStatusService
{
    /**
     * Suspend an active company member.
     */
    public function suspend(
        Company $company,
        string $membershipId
    ): CompanyMembership {
        return DB::transaction(function () use (
            $company,
            $membershipId
        ) {
            $membership = CompanyMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'active') {
                abort(409, 'Only active company members can be suspended.');
            }

            // Protect the original company owner.
            $isOwner = $membership->user_id === $company->created_by
                || $membership->roles()
                    ->where('roles.slug', 'company-owner')
                    ->exists();

            if ($isOwner) {
                abort(403, 'The company owner cannot be suspended.');
            }

            $membership->update([
                'membership_status' => 'suspended',
            ]);

            return $membership->fresh()->load('roles');
        });
    }

    /**
     * Reactivate a suspended company member.
     */
    public function reactivate(
        Company $company,
        string $membershipId
    ): CompanyMembership {
        return DB::transaction(function () use (
            $company,
            $membershipId
        ) {
            $membership = CompanyMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'suspended') {
                abort(409, 'Only suspended company members can be reactivated.');
            }

            $membership->update([
                'membership_status' => 'active',
            ]);

            return $membership->fresh()->load('roles');
        });
    }
}