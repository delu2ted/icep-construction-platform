<?php

namespace App\Services\Project;

use App\Models\Company;
use App\Models\Project;
use App\Models\ProjectMembership;
use Illuminate\Support\Facades\DB;

class ProjectMemberRoleService
{
    /**
     * Update the roles assigned to an active project member.
     */
    public function updateRoles(
        Company $company,
        Project $project,
        string $membershipId,
        array $roleIds
    ): ProjectMembership {
        return DB::transaction(function () use (
            $company,
            $project,
            $membershipId,
            $roleIds
        ) {
            $lockedProject = Project::where('id', $project->id)
                ->where('company_id', $company->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at !== null) {
                abort(403, 'Archived projects cannot have member roles modified.');
            }

            $membership = ProjectMembership::where('id', $membershipId)
                ->where('company_id', $company->id)
                ->where('project_id', $lockedProject->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($membership->membership_status !== 'active') {
                abort(
                    409,
                    'Only active project members can have their roles updated.'
                );
            }

            // Protect the original project creator.
            $isAdministrator = $membership->user_id === $lockedProject->created_by
                || $membership->roles()
                    ->where('roles.slug', 'project-administrator')
                    ->exists();

            if ($isAdministrator) {
                abort(
                    403,
                    'The project administrator roles cannot be modified.'
                );
            }

            // Prevent assigning the project administrator role to another member.
            $containsAdministratorRole = $lockedProject->roles()
                ->whereIn('id', $roleIds)
                ->where('slug', 'project-administrator')
                ->exists();

            if ($containsAdministratorRole) {
                abort(
                    403,
                    'The project administrator role cannot be assigned through member role management.'
                );
            }

            // Replace the member's existing project roles.
            $membership->roles()->sync(
                collect($roleIds)
                    ->mapWithKeys(fn ($roleId) => [
                        $roleId => [
                            'project_id' => $lockedProject->id,
                            'company_id' => $company->id,
                        ],
                    ])
                    ->all()
            );

            return $membership->fresh()->load('roles');
        });
    }
}