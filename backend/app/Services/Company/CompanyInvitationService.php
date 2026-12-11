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

    public function accept(
        User $user,
        Company $company,
        string $membershipId
    ): CompanyMembership {
        return DB::transaction(function () use (
            $user,
            $company,
            $membershipId
        ) {
            $membership = CompanyMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->user_id !== $user->id) {
                abort(403, 'You cannot accept another user\'s invitation.');
            }

            if ($membership->membership_status !== 'pending') {
                abort(409, 'This invitation is no longer pending.');
            }

            $membership->membership_status = 'active';
            $membership->joined_at = now();
            $membership->save();

            return $membership->fresh();
        });
    }

    public function revoke(
        Company $company,
        string $membershipId
    ): void {
        DB::transaction(function () use ($company, $membershipId) {
            $membership = CompanyMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'pending') {
                abort(409, 'Only pending invitations can be revoked.');
            }

            $membership->delete();
        });
    }


}