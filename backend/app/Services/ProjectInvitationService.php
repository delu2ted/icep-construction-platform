<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectInvitationService
{
    public function invite(
        User $inviter,
        Company $company,
        Project $project,
        array $data
    ): ProjectMembership {
        return DB::transaction(function () use (
            $inviter,
            $company,
            $project,
            $data
        ) {
            $companyMembership = $company->memberships()
                ->where('user_id', $data['user_id'] ?? User::where(
                    'email',
                    $data['email']
                )->value('id'))
                ->where('membership_status', 'active')
                ->first();

            if (! $companyMembership) {
                throw ValidationException::withMessages([
                    'email' => [
                        'The selected user must be an active member of this company.',
                    ],
                ]);
            }

            $user = $companyMembership->user;

            $existingMembership = ProjectMembership::where(
                'project_id',
                $project->id
            )
                ->where('user_id', $user->id)
                ->exists();

            if ($existingMembership) {
                abort(409, 'This user already has a membership in this project.');
            }

            $roles = Role::whereIn('id', $data['role_ids'])
                ->where('company_id', $company->id)
                ->where('project_id', $project->id)
                ->where('scope', 'project')
                ->where('is_active', true)
                ->get();

            if ($roles->count() !== count(array_unique($data['role_ids']))) {
                throw ValidationException::withMessages([
                    'role_ids' => [
                        'One or more selected roles are invalid for this project.',
                    ],
                ]);
            }

            $membership = ProjectMembership::create([
                'project_id' => $project->id,
                'company_id' => $company->id,
                'user_id' => $user->id,
                'company_membership_id' => $companyMembership->id,
                'membership_status' => 'pending',
                'invited_by' => $inviter->id,
                'invited_at' => now(),
            ]);

            foreach ($roles as $role) {
                $membership->roles()->attach($role->id, [
                    'project_id' => $project->id,
                    'company_id' => $company->id,
                ]);
            }

            return $membership->load([
                'user:id,name,email',
                'inviter:id,name,email',
                'roles:id,name,slug',
            ]);
        });
    }

    public function accept(
        User $user,
        Company $company,
        Project $project,
        string $membershipId
    ): ProjectMembership {
        return DB::transaction(function () use (
            $user,
            $company,
            $project,
            $membershipId
        ) {
            // Lock the project and verify that it is not archived.
            $lockedProject = Project::where('id', $project->id)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at !== null) {
                abort(403, 'Invitations cannot be accepted for archived projects.');
            }

            // Retrieve and lock the invitation.
            $membership = ProjectMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->where('project_id', $lockedProject->id)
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
        Project $project,
        string $membershipId
    ): void {
        DB::transaction(function () use (
            $company,
            $project,
            $membershipId
        ) {
            $lockedProject = Project::where('id', $project->id)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at !== null) {
                abort(403, 'Invitations cannot be revoked for archived projects.');
            }

            $membership = ProjectMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->where('project_id', $lockedProject->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'pending') {
                abort(409, 'Only pending project invitations can be revoked.');
            }

            $membership->delete();
        });
    }

    
}