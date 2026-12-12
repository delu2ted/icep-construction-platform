<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use App\Services\Authorization\PermissionService;

class CompanyPolicy
{
    public function __construct(
        protected PermissionService $permissionService
    ) {}

    /**
     * Determine whether the user can view companies.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view a company.
     */
    public function view(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.view'
        );
    }

    /**
     * Determine whether the user can create companies.
     */
    public function create(User $user): bool
    {
        // Company creation is handled separately.
        return true;
    }

    /**
     * Determine whether the user can update a company.
     */
    public function update(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.update'
        );
    }

    /**
     * Determine whether the user can invite members to a company.
     */
    public function inviteMembers(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.invite'
        );
    }

    /**
     * Determine whether the user can revoke company invitations.
     */
    public function revokeInvitations(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.remove'
        );
    }

    /**Only users with the 'companies.members.view' permission can list members */
    public function viewMembers(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.view'
        );
    }

    /**
     * Determine whether the user can update company member roles.
     */
    public function updateMemberRoles(
        User $user,
        Company $company
    ): bool {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.update'
        );
    }

    /**
     * Determine whether the user can suspend a company member.
     */
    public function suspendMember(
        User $user,
        Company $company
    ): bool {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.update'
        );
    }

    /**
     * Determine whether the user can reactivate a company member.
     */
    public function reactivateMember(
        User $user,
        Company $company
    ): bool {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.update'
        );
    }

    /** Determine whether the user can permanently remove a company member.*/
    public function removeMember(
        User $user,
        Company $company
    ): bool {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.members.remove'
        );
    }

    /**
     * Determine whether the user can delete a company.
     */
    public function delete(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.delete'
        );
    }

    /**
     * Determine whether the user can restore a company.
     */
    public function restore(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.restore'
        );
    }

    /**
     * Determine whether the user can permanently delete a company.
     */
    public function forceDelete(User $user, Company $company): bool
    {
        return $this->permissionService->userCanInCompany(
            $user,
            $company,
            'companies.force-delete'
        );
    }
}