<?php

namespace App\Services\Project;

use App\Models\Company;
use App\Models\Project;
use App\Models\ProjectMembership;
use Illuminate\Support\Facades\DB;

class ProjectMemberStatusService
{
    /**
     * Suspend an active project member.
     */
    public function suspend(
        Company $company,
        Project $project,
        string $membershipId
    ): ProjectMembership {
        return DB::transaction(function () use (
            $company,
            $project,
            $membershipId
        ) {
            $lockedProject = Project::where('id', $project->id)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at !== null) {
                abort(403, 'Members of archived projects cannot be suspended.');
            }

            $membership = ProjectMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->where('project_id', $lockedProject->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'active') {
                abort(
                    409,
                    'Only active project members can be suspended.'
                );
            }

            // Protect the original project creator and administrator.
            $isAdministrator = $membership->user_id === $lockedProject->created_by
                || $membership->roles()
                    ->where('roles.slug', 'project-administrator')
                    ->exists();

            if ($isAdministrator) {
                abort(
                    403,
                    'The project administrator cannot be suspended.'
                );
            }

            // Suspend only the project membership.
            // Company membership and assigned roles remain unchanged.
            $membership->update([
                'membership_status' => 'suspended',
            ]);

            return $membership->fresh()->load('roles');
        });
    }

    /**
     * Reactivate a suspended project member.
     */
    public function reactivate(
        Company $company,
        Project $project,
        string $membershipId
    ): ProjectMembership {
        return DB::transaction(function () use (
            $company,
            $project,
            $membershipId
        ) {
            $lockedProject = Project::where('id', $project->id)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at !== null) {
                abort(403, 'Members of archived projects cannot be reactivated.');
            }

            $membership = ProjectMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->where('project_id', $lockedProject->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'suspended') {
                abort(
                    409,
                    'Only suspended project members can be reactivated.'
                );
            }

            // The associated company membership must still be active.
            $companyMembership = $membership->companyMembership()
                ->lockForUpdate()
                ->first();

            if (
                !$companyMembership
                || $companyMembership->membership_status !== 'active'
            ) {
                abort(
                    409,
                    'The member must have an active company membership before project reactivation.'
                );
            }

            // Restore project membership without changing assigned roles.
            $membership->update([
                'membership_status' => 'active',
            ]);

            return $membership->fresh()->load('roles');
        });
    }
}