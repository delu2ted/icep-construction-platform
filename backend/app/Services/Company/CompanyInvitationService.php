<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompanyInvitationService
{
    public function invite(
        User $inviter,
        Company $company,
        array $data
    ): CompanyMembership {

        return DB::transaction(function () use (
            $inviter,
            $company,
            $data
        ) {
            // Find the user being invited.
            $invitee = User::where('email', $data['email'])
                ->firstOrFail();

            // Prevent duplicate memberships and invitations.
            $existingMembership = CompanyMembership::where(
                'company_id',
                $company->id
            )
                ->where('user_id', $invitee->id)
                ->exists();

            if ($existingMembership) {
                abort(409, 'This user already has a membership or invitation.');
            }

            // Create the pending membership.
            $membership = CompanyMembership::create([
                'company_id' => $company->id,
                'user_id' => $invitee->id,
                'membership_status' => 'pending',
                'invited_by' => $inviter->id,
                'invited_at' => now(),
            ]);

            // Assign the selected company role.
            $membership->roles()->attach(
                $data['role_id'],
                [
                    'company_id' => $company->id,
                ]
            );

            return $membership->load([
                'user',
                'inviter',
                'roles',
            ]);
        });
    }
}