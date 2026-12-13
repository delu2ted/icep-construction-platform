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
     * Determine whether the user can change project status.
     */
    public function updateStatus(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.status.update'
        );
    }

    /**
     * Determine whether the user can reopen a completed project.
     */
    public function reopen(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.status.reopen'
        );
    }

    /**
     * Determine whether the user can archive a project.
     */
    public function archive(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.archive'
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



    /**
     * Determine whether the user can view project members.
     */
    public function viewMembers(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.members.view'
        );
    }

    /**
     * Determine whether the user can invite project members.
     */
    public function inviteMembers(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.members.invite'
        );
    }

    /**
     * Determine whether the user can revoke project invitations.
     */
    public function revokeInvitations(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.members.remove'
        );
    }

    /**
     * Determine whether the user can update project member roles.
     */
    public function updateMemberRoles(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.members.update'
        );
    }

    /**
     * Determine whether the user can suspend a project member.
     */
    public function suspendMember(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.members.suspend'
        );
    }

    /**
     * Determine whether the user can reactivate a suspended project member.
     */
    public function reactivateMember(User $user, Project $project): bool
    {
        return $this->permissionService->userCanInProject(
            $user,
            $project,
            'projects.members.reactivate'
        );
    }
}