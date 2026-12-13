<?php

namespace App\Services\Authorization;

use App\Models\Company;
use App\Models\Project;
use App\Models\User;

class PermissionService
{
    /**
     * Check whether a user has a permission within a company.
     */
    public function userCanInCompany(
        User $user,
        Company $company,
        string $permission
    ): bool {
        // Reject inactive or deleted companies.
        if (!$company->exists || $company->trashed()) {
            return false;
        }

        if ($company->status !== 'active') {
            return false;
        }

        return $user->companyMemberships()
            ->where('company_id', $company->id)
            ->where('membership_status', 'active')
            
            ->whereHas('roles', function ($roleQuery) use ($permission, $company) {

                $roleQuery
                    ->where('roles.scope', 'company')
                    ->whereNull('roles.project_id')
                    ->where('roles.company_id', $company->id)
                    ->where('roles.is_active', true)
                    ->whereHas('permissions', function ($permissionQuery) use ($permission) {

                        $permissionQuery
                            ->where('permissions.slug', $permission)
                            ->where('permissions.is_active', true);

                    });

            })
            ->exists();
    }

    /**
     * Check whether a user has a permission within a project.
     */
    public function userCanInProject(
        User $user,
        Project $project,
        string $permission
    ): bool {
       // Reject deleted projects.
        if (!$project->exists || $project->trashed()) {
            return false;
        }

        // Archived projects cannot use normal project permissions.
        // Restoration is the only permitted operation.
        if (
            $project->archived_at !== null
            && $permission !== 'projects.restore'
        ) {
            return false;
        }

        return $user->projectMemberships()
            ->where('project_id', $project->id)
            ->where('company_id', $project->company_id)
            ->where('membership_status', 'active')

            // Company membership must also be active.
            ->whereHas('companyMembership', function ($query) {
                $query->where('membership_status', 'active');
            })

            // Company must be active.
            ->whereHas('company', function ($query) {
                $query->where('status', 'active');
            })

            // Check project-specific roles.
            ->whereHas('roles', function ($roleQuery) use ($project, $permission) {

                $roleQuery
                    ->where('roles.scope', 'project')
                    ->where('roles.project_id', $project->id)
                    ->where('roles.company_id', $project->company_id)
                    ->where('roles.is_active', true)
                    ->whereHas('permissions', function ($permissionQuery) use ($permission) {

                        $permissionQuery
                            ->where('permissions.slug', $permission)
                            ->where('permissions.is_active', true);

                    });

            })
            ->exists();
    }
}