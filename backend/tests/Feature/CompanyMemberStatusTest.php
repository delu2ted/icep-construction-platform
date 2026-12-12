<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyMemberStatusTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $creator): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction-' . Str::uuid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }

    private function createMember(
        Company $company,
        User $user,
        string $status = 'active'
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => $status,
            'joined_at' => $status === 'active' ? now() : null,
            'invited_at' => $status === 'pending' ? now() : null,
        ]);
    }

    private function createCompanyRole(
        Company $company,
        string $name,
        string $slug
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'name' => $name,
            'slug' => $slug,
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    private function createProject(
        Company $company,
        User $creator
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Commercial Tower',
            'code' => 'PRJ-' . Str::random(8),
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
        ]);
    }

    private function grantUpdatePermission(
        User $user,
        Company $company
    ): void {
        $membership = $this->createMember($company, $user);

        $permission = Permission::create([
            'name' => 'Update Company Members',
            'slug' => 'companies.members.update',
            'module' => 'companies',
            'is_active' => true,
        ]);

        $role = $this->createCompanyRole(
            $company,
            'Company Manager',
            'company-manager'
        );

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);
    }

    private function suspendUrl(
        Company $company,
        CompanyMembership $membership
    ): string {
        return "/api/v1/companies/{$company->id}/members/{$membership->id}/suspend";
    }

    private function reactivateUrl(
        Company $company,
        CompanyMembership $membership
    ): string {
        return "/api/v1/companies/{$company->id}/members/{$membership->id}/reactivate";
    }

    public function test_authorized_manager_can_suspend_active_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Company member suspended successfully.'
            )
            ->assertJsonPath(
                'data.membership_status',
                'suspended'
            );

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
            'membership_status' => 'suspended',
        ]);
    }

    public function test_suspension_preserves_company_roles_and_project_memberships(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        $companyRole = $this->createCompanyRole(
            $company,
            'Engineer',
            'engineer'
        );

        $membership->roles()->attach($companyRole->id, [
            'company_id' => $company->id,
        ]);

        $project = $this->createProject($company, $owner);

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $membership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $projectRole = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Site Engineer',
            'slug' => 'site-engineer',
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $projectMembership->roles()->attach($projectRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )->assertOk();

        $this->assertDatabaseHas('company_membership_roles', [
            'company_membership_id' => $membership->id,
            'role_id' => $companyRole->id,
            'company_id' => $company->id,
        ]);

        $this->assertDatabaseHas('project_memberships', [
            'id' => $projectMembership->id,
            'company_membership_id' => $membership->id,
        ]);

        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $projectMembership->id,
            'role_id' => $projectRole->id,
        ]);
    }

    public function test_suspended_member_cannot_access_company_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $membership = $this->createMember($company, $member);

        $permission = Permission::create([
            'name' => 'View Company',
            'slug' => 'companies.view',
            'module' => 'companies',
            'is_active' => true,
        ]);

        $role = $this->createCompanyRole(
            $company,
            'Company Viewer',
            'company-viewer'
        );

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);

        $permissionService = app(PermissionService::class);

        $this->assertTrue(
            $permissionService->userCanInCompany(
                $member,
                $company,
                'companies.view'
            )
        );

        $membership->update([
            'membership_status' => 'suspended',
        ]);

        $this->assertFalse(
            $permissionService->userCanInCompany(
                $member,
                $company,
                'companies.view'
            )
        );
    }

    public function test_suspended_member_cannot_access_project_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $membership = $this->createMember($company, $member);

        $project = $this->createProject($company, $owner);

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $membership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $permission = Permission::create([
            'name' => 'View Project',
            'slug' => 'projects.view',
            'module' => 'projects',
            'is_active' => true,
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Project Viewer',
            'slug' => 'project-viewer',
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $projectMembership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $permissionService = app(PermissionService::class);

        $this->assertTrue(
            $permissionService->userCanInProject(
                $member,
                $project,
                'projects.view'
            )
        );

        $membership->update([
            'membership_status' => 'suspended',
        ]);

        $this->assertFalse(
            $permissionService->userCanInProject(
                $member,
                $project,
                'projects.view'
            )
        );
    }

    public function test_pending_membership_cannot_be_suspended(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $invitee,
            'pending'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )->assertConflict();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
            'membership_status' => 'pending',
        ]);
    }

    public function test_already_suspended_member_cannot_be_suspended_again(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )->assertConflict();
    }

    public function test_company_owner_cannot_be_suspended(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $ownerMembership = $this->createMember($company, $owner);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $ownerMembership)
        )->assertForbidden();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $ownerMembership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_user_without_update_permission_cannot_suspend_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->createMember($company, $manager);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_suspend_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $membership = $this->createMember($company, $member);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )->assertUnauthorized();
    }

    public function test_member_from_another_company_cannot_be_suspended(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $companyA = $this->createCompany($ownerA);
        $companyB = $this->createCompany($ownerB);

        $this->grantUpdatePermission($manager, $companyA);

        $membership = $this->createMember($companyB, $member);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($companyA, $membership)
        )->assertNotFound();
    }

    public function test_authorized_manager_can_reactivate_suspended_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->reactivateUrl($company, $membership)
        )
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Company member reactivated successfully.'
            )
            ->assertJsonPath(
                'data.membership_status',
                'active'
            );

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_reactivation_restores_company_and_project_permissions(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $member,
            'suspended'
        );

        $companyPermission = Permission::create([
            'name' => 'View Company',
            'slug' => 'companies.view',
            'module' => 'companies',
            'is_active' => true,
        ]);

        $companyRole = $this->createCompanyRole(
            $company,
            'Company Viewer',
            'company-viewer'
        );

        $companyRole->permissions()->attach($companyPermission->id);

        $membership->roles()->attach($companyRole->id, [
            'company_id' => $company->id,
        ]);

        $project = $this->createProject($company, $owner);

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $membership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $projectPermission = Permission::create([
            'name' => 'View Project',
            'slug' => 'projects.view',
            'module' => 'projects',
            'is_active' => true,
        ]);

        $projectRole = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Project Viewer',
            'slug' => 'project-viewer',
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $projectRole->permissions()->attach($projectPermission->id);

        $projectMembership->roles()->attach($projectRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $permissionService = app(PermissionService::class);

        $this->assertFalse(
            $permissionService->userCanInCompany(
                $member,
                $company,
                'companies.view'
            )
        );

        $this->assertFalse(
            $permissionService->userCanInProject(
                $member,
                $project,
                'projects.view'
            )
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->reactivateUrl($company, $membership)
        )->assertOk();

        $this->assertTrue(
            $permissionService->userCanInCompany(
                $member,
                $company,
                'companies.view'
            )
        );

        $this->assertTrue(
            $permissionService->userCanInProject(
                $member,
                $project,
                'projects.view'
            )
        );
    }

    public function test_active_member_cannot_be_reactivated(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->reactivateUrl($company, $membership)
        )->assertConflict();
    }

    public function test_pending_member_cannot_be_reactivated(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $member,
            'pending'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->reactivateUrl($company, $membership)
        )->assertConflict();
    }

    public function test_user_without_update_permission_cannot_reactivate_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->createMember($company, $manager);

        $membership = $this->createMember(
            $company,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->reactivateUrl($company, $membership)
        )->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_reactivate_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $membership = $this->createMember(
            $company,
            $member,
            'suspended'
        );

        $this->patchJson(
            $this->reactivateUrl($company, $membership)
        )->assertUnauthorized();
    }

    public function test_suspended_members_user_account_remains_intact(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->suspendUrl($company, $membership)
        )->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'email' => $member->email,
        ]);
    }
}