<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectMemberStatusTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $creator): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-' . Str::uuid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }

    private function createProject(
        Company $company,
        User $creator
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Kigali Office Construction',
            'code' => 'PRJ-' . Str::uuid(),
            'project_type' => 'Commercial',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
        ]);
    }

    private function createProjectRole(
        Company $company,
        Project $project,
        string $name = 'Engineer',
        string $slug = 'engineer'
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => $name,
            'slug' => $slug === 'project-administrator'
                ? $slug
                : $slug . '-' . Str::uuid(),
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    private function grantStatusPermission(
        User $user,
        Company $company,
        Project $project,
        string $permissionSlug
    ): void {
        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $permission = Permission::firstOrCreate(
            ['slug' => $permissionSlug],
            [
                'name' => $permissionSlug,
                'module' => 'projects',
                'description' => 'Manage project member status.',
                'is_active' => true,
            ]
        );

        $role = $this->createProjectRole(
            $company,
            $project,
            'Project Manager',
            'project-manager'
        );

        $role->permissions()->attach($permission->id);

        $projectMembership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);
    }

    private function createMember(
        Company $company,
        Project $project,
        User $user,
        string $status = 'active'
    ): ProjectMembership {
        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => $status,
            'joined_at' => $status === 'active' ? now() : null,
            'invited_at' => $status === 'pending' ? now() : null,
        ]);
    }

    private function statusUrl(
        Company $company,
        Project $project,
        ProjectMembership $membership,
        string $action
    ): string {
        return "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/{$action}";
    }

    public function test_authorized_user_can_suspend_project_member(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.suspend'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $role = $this->createProjectRole($company, $project);

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'suspend')
        )->assertOk()
            ->assertJsonPath(
                'message',
                'Project member suspended successfully.'
            )
            ->assertJsonPath(
                'data.membership_status',
                'suspended'
            );

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'suspended',
        ]);

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->company_membership_id,
            'membership_status' => 'active',
        ]);

        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_user_without_suspend_permission_cannot_suspend_member(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->createMember($company, $project, $manager);

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'suspend')
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_member_from_another_project_cannot_be_suspended(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $projectA = $this->createProject($company, $creator);
        $projectB = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $projectA,
            'projects.members.suspend'
        );

        $membership = $this->createMember(
            $company,
            $projectB,
            $member
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $projectA, $membership, 'suspend')
        )->assertNotFound();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_pending_project_membership_cannot_be_suspended(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.suspend'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $invitee,
            'pending'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'suspend')
        )->assertConflict();
    }

    public function test_already_suspended_member_cannot_be_suspended_again(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.suspend'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'suspend')
        )->assertConflict();
    }

    public function test_project_administrator_cannot_be_suspended(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.suspend'
        );

        $ownerMembership = $this->createMember(
            $company,
            $project,
            $owner
        );

        $adminRole = $this->createProjectRole(
            $company,
            $project,
            'Project Administrator',
            'project-administrator'
        );

        $ownerMembership->roles()->attach($adminRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $ownerMembership, 'suspend')
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $ownerMembership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_authorized_user_can_reactivate_suspended_member(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.reactivate'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        $role = $this->createProjectRole($company, $project);

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertOk()
            ->assertJsonPath(
                'message',
                'Project member reactivated successfully.'
            )
            ->assertJsonPath(
                'data.membership_status',
                'active'
            );

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);

        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_user_without_reactivate_permission_cannot_reactivate_member(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->createMember($company, $project, $manager);

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertForbidden();
    }

    public function test_active_project_member_cannot_be_reactivated(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.reactivate'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertConflict();
    }

    public function test_member_cannot_be_reactivated_if_company_membership_is_suspended(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.reactivate'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        $membership->companyMembership->update([
            'membership_status' => 'suspended',
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertConflict();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'suspended',
        ]);
    }

    public function test_member_cannot_be_suspended_in_an_archived_project(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.suspend'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'suspend')
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_member_cannot_be_reactivated_in_an_archived_project(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.reactivate'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'suspended',
        ]);
    }

    public function test_unauthenticated_user_cannot_suspend_or_reactivate_member(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'suspend')
        )->assertUnauthorized();

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertUnauthorized();
    }

    public function test_reactivated_member_can_access_project_again(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantStatusPermission(
            $manager,
            $company,
            $project,
            'projects.members.reactivate'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->patchJson(
            $this->statusUrl($company, $project, $membership, 'reactivate')
        )->assertOk();

        $membership->refresh();

        $this->assertSame('active', $membership->membership_status);

        // Verify that the member can now access project permissions.
        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.view'],
            [
                'name' => 'View Project',
                'module' => 'projects',
                'is_active' => true,
            ]
        );

        $role = $this->createProjectRole(
            $company,
            $project,
            'Project Viewer',
            'project-viewer'
        );

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $this->assertTrue(
            app(\App\Services\Authorization\PermissionService::class)
                ->userCanInProject($member, $project, 'projects.view')
        );
    }
}