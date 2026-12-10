<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionService;
use App\Models\Company;

class ProjectPolicy
{
    public function __construct(
        protected PermissionService $permissionService
    ) {}

    /**
     * Determine whether the user can view projects.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view a project.
     */
    public function view(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.view'
        );
    }


    /**
     * Determine whether the user can create a project
     * within a particular company.
     */
    public function create(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'projects.create'
        );
    }

    /**
     * Determine whether the user can update a project.
     */
    public function update(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.update'
        );
    }

    /**
     * Determine whether the user can delete a project.
     */
    public function delete(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.delete'
        );
    }

    /**
     * Determine whether the user can restore a project.
     */
    public function restore(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.restore'
        );
    }

    /**
     * Determine whether the user can permanently delete a project.
     */
    public function forceDelete(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.force-delete'
        );
    }
}