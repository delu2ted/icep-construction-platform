<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected ProjectPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = app(ProjectPolicy::class);
    }

    private function createCompany(): Company
    {
        $user = User::factory()->create();

        return Company::create([
            'name' => 'Test Construction Company',
            'slug' => 'test-company-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createProject(Company $company): Project
    {
        $creator = User::factory()->create();

        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Test Construction Project',
            'code' => 'TEST-' . uniqid(),
            'project_type' => 'building',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'draft',
        ]);
    }

    private function createProjectMember(
        Project $project,
        User $user
    ): ProjectMembership {
        $companyMembership = CompanyMembership::firstOrCreate(
            [
                'company_id' => $project->company_id,
                'user_id' => $user->id,
            ],
            [
                'membership_status' => 'active',
                'joined_at' => now(),
            ]
        );

        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $project->company_id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function assignProjectPermission(
        Project $project,
        User $user,
        string $permissionSlug,
        bool $roleActive = true,
        bool $permissionActive = true
    ): void {
        $projectMembership = $this->createProjectMember($project, $user);

        $permission = Permission::create([
            'name' => ucfirst(str_replace('.', ' ', $permissionSlug)),
            'slug' => $permissionSlug,
            'module' => 'projects',
            'is_active' => $permissionActive,
        ]);

        $role = Role::create([
            'company_id' => $project->company_id,
            'project_id' => $project->id,
            'name' => 'Test Project Role',
            'slug' => 'test-role-' . uniqid(),
            'description' => 'Test role',
            'scope' => 'project',
            'is_system' => false,
            'is_active' => $roleActive,
        ]);

        $role->permissions()->attach($permission->id);

        $projectMembership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $project->company_id,
        ]);
    }

    public function test_user_with_project_view_permission_can_view_project(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->assignProjectPermission(
            $project,
            $user,
            'projects.view'
        );

        $this->assertTrue(
            $this->policy->view($user, $project)
        );
    }

    public function test_user_without_project_view_permission_cannot_view_project(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->createProjectMember($project, $user);

        $this->assertFalse(
            $this->policy->view($user, $project)
        );
    }

    public function test_user_with_project_update_permission_can_update_project(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->assignProjectPermission(
            $project,
            $user,
            'projects.update'
        );

        $this->assertTrue(
            $this->policy->update($user, $project)
        );
    }

    public function test_user_without_project_update_permission_cannot_update_project(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->createProjectMember($project, $user);

        $this->assertFalse(
            $this->policy->update($user, $project)
        );
    }

    public function test_suspended_project_member_cannot_view_project(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->assignProjectPermission(
            $project,
            $user,
            'projects.view'
        );

        $membership = ProjectMembership::where(
            'project_id',
            $project->id
        )->where('user_id', $user->id)->firstOrFail();

        $membership->update([
            'membership_status' => 'suspended',
        ]);

        $this->assertFalse(
            $this->policy->view($user, $project)
        );
    }

    public function test_project_permission_does_not_transfer_to_another_project(): void
    {
        $company = $this->createCompany();

        $projectA = $this->createProject($company);
        $projectB = $this->createProject($company);

        $user = User::factory()->create();

        $this->assignProjectPermission(
            $projectA,
            $user,
            'projects.view'
        );

        $this->assertTrue(
            $this->policy->view($user, $projectA)
        );

        $this->assertFalse(
            $this->policy->view($user, $projectB)
        );
    }

    public function test_inactive_project_role_cannot_grant_access(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->assignProjectPermission(
            $project,
            $user,
            'projects.view',
            roleActive: false
        );

        $this->assertFalse(
            $this->policy->view($user, $project)
        );
    }

    public function test_inactive_permission_cannot_grant_access(): void
    {
        $company = $this->createCompany();
        $project = $this->createProject($company);
        $user = User::factory()->create();

        $this->assignProjectPermission(
            $project,
            $user,
            'projects.view',
            permissionActive: false
        );

        $this->assertFalse(
            $this->policy->view($user, $project)
        );
    }
}