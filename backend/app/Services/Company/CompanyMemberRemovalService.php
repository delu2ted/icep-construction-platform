<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\CompanyMembership;
use Illuminate\Support\Facades\DB;

class CompanyMemberRemovalService
{
    /**
     * Permanently remove a company member.
     */
    public function remove(
        Company $company,
        string $membershipId
    ): void {
        DB::transaction(function () use ($company, $membershipId) {

            $membership = CompanyMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array(
                $membership->membership_status,
                ['active', 'suspended'],
                true
            )) {
                abort(409, 'Only active or suspended company members can be permanently removed.');
            }

            // Protect the original company owner.
            $isOwner = $membership->user_id === $company->created_by
                || $membership->roles()
                    ->where('roles.slug', 'company-owner')
                    ->exists();

            if ($isOwner) {
                abort(403, 'The company owner cannot be removed.');
            }

            // Foreign-key cascades remove associated role assignments
            // and project memberships.
            $membership->delete();
        });
    }
}
