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

class ProjectMemberRoleUpdateTest extends TestCase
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
        string $slug = 'engineer',
        bool $active = true
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => $name,
            'slug' => $slug === 'project-administrator' ? $slug : $slug . '-' . Str::uuid(),
            'scope' => 'project',
            'is_system' => false,
            'is_active' => $active,
        ]);
    }

    private function grantUpdatePermission(
        User $user,
        Company $company,
        Project $project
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
            ['slug' => 'projects.members.update'],
            [
                'name' => 'Update Project Members',
                'module' => 'projects',
                'description' => 'Update project member roles and status.',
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

    private function updateUrl(
        Company $company,
        Project $project,
        ProjectMembership $membership
    ): string {
        return "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/roles";
    }

    public function test_authorized_user_can_update_project_member_roles(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $project);

        $oldRole = $this->createProjectRole(
            $company,
            $project,
            'Viewer',
            'viewer'
        );

        $newRole = $this->createProjectRole(
            $company,
            $project,
            'Engineer',
            'engineer'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $membership->roles()->attach($oldRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $response = $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$newRole->id]]
        );

        $response->assertOk()
            ->assertJsonPath(
                'message',
                'Project member roles updated successfully.'
            )
            ->assertJsonPath('data.membership_id', $membership->id)
            ->assertJsonPath('data.project_id', $project->id)
            ->assertJsonCount(1, 'data.roles')
            ->assertJsonPath('data.roles.0.id', $newRole->id);

        $this->assertDatabaseMissing('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $oldRole->id,
        ]);

        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $newRole->id,
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_user_without_update_permission_cannot_update_project_member_roles(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->createMember($company, $project, $manager);

        $role = $this->createProjectRole($company, $project);

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$role->id]]
        )->assertForbidden();
    }

    public function test_member_from_another_project_cannot_be_updated(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $projectA = $this->createProject($company, $creator);
        $projectB = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $projectA);

        $role = $this->createProjectRole(
            $company,
            $projectA
        );

        $membership = $this->createMember(
            $company,
            $projectB,
            $member
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $projectA, $membership),
            ['role_ids' => [$role->id]]
        )->assertNotFound();
    }

    public function test_pending_project_membership_roles_cannot_be_updated(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $project);

        $role = $this->createProjectRole($company, $project);

        $membership = $this->createMember(
            $company,
            $project,
            $invitee,
            'pending'
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$role->id]]
        )->assertConflict();
    }

    public function test_project_administrator_roles_cannot_be_modified(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $membership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.members.update'],
            [
                'name' => 'Update Project Members',
                'module' => 'projects',
                'is_active' => true,
            ]
        );

        $adminRole = $this->createProjectRole(
            $company,
            $project,
            'Project Administrator',
            'project-administrator'
        );

        $adminRole->permissions()->attach($permission->id);

        $membership->roles()->attach($adminRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $anotherRole = $this->createProjectRole(
            $company,
            $project,
            'Engineer',
            'engineer'
        );

        Sanctum::actingAs($owner);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$anotherRole->id]]
        )->assertForbidden();

        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $adminRole->id,
        ]);
    }

    public function test_project_administrator_role_cannot_be_assigned_to_another_member(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $project);

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $adminRole = $this->createProjectRole(
            $company,
            $project,
            'Project Administrator',
            'project-administrator'
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$adminRole->id]]
        )->assertForbidden();

        $this->assertDatabaseMissing('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $adminRole->id,
        ]);
    }

    public function test_role_from_another_project_cannot_be_assigned(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $projectA = $this->createProject($company, $creator);
        $projectB = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $projectA);

        $membership = $this->createMember(
            $company,
            $projectA,
            $member
        );

        $foreignRole = $this->createProjectRole(
            $company,
            $projectB
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $projectA, $membership),
            ['role_ids' => [$foreignRole->id]]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('role_ids.0');
    }

    public function test_inactive_project_role_cannot_be_assigned(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $project);

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $inactiveRole = $this->createProjectRole(
            $company,
            $project,
            'Inactive Engineer',
            'inactive-engineer',
            false
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$inactiveRole->id]]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('role_ids.0');
    }

    public function test_member_roles_cannot_be_updated_in_an_archived_project(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->grantUpdatePermission($manager, $company, $project);

        $oldRole = $this->createProjectRole(
            $company,
            $project,
            'Viewer',
            'viewer'
        );

        $newRole = $this->createProjectRole(
            $company,
            $project,
            'Engineer',
            'engineer'
        );

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $membership->roles()->attach($oldRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$newRole->id]]
        )->assertForbidden();

        // The original role assignment must remain unchanged.
        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $oldRole->id,
        ]);

        $this->assertDatabaseMissing('project_membership_roles', [
            'project_membership_id' => $membership->id,
            'role_id' => $newRole->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_update_project_member_roles(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $membership = $this->createMember(
            $company,
            $project,
            $member
        );

        $role = $this->createProjectRole($company, $project);

        $this->putJson(
            $this->updateUrl($company, $project, $membership),
            ['role_ids' => [$role->id]]
        )->assertUnauthorized();
    }
}