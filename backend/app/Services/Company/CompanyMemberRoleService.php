<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\CompanyMembership;
use Illuminate\Support\Facades\DB;

class CompanyMemberRoleService
{
    /**
     * Update the roles assigned to an active company member.
     */
    public function updateRoles(
        Company $company,
        string $membershipId,
        array $roleIds
    ): CompanyMembership {
        return DB::transaction(function () use (
            $company,
            $membershipId,
            $roleIds
        ) {
            $membership = CompanyMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'active') {
                abort(409, 'Only active company members can have their roles updated.');
            }

            // Protect the original company owner.
            $isOwner = $membership->user_id === $company->created_by
                || $membership->roles()
                    ->where('roles.slug', 'company-owner')
                    ->exists();

            if ($isOwner) {
                abort(403, 'The company owner roles cannot be modified.');
            }

            // Prevent assigning the company-owner role through this operation.
            $containsOwnerRole = $company->roles()
                ->whereIn('id', $roleIds)
                ->where('slug', 'company-owner')
                ->exists();

            if ($containsOwnerRole) {
                abort(403, 'The company-owner role cannot be assigned through member role management.');
            }

            // Replace the member's existing company roles.
            $membership->roles()->sync(
                collect($roleIds)
                    ->mapWithKeys(fn ($roleId) => [
                        $roleId => ['company_id' => $company->id],
                    ])
                    ->all()
            );

            return $membership->fresh()->load('roles');
        });
    }
}