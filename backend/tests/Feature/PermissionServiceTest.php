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
use Tests\TestCase;

class PermissionServiceTest extends TestCase
{
    use RefreshDatabase;

    private PermissionService $permissionService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->permissionService = app(PermissionService::class);
    }

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ABC Construction',
            'slug' => 'abc-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createProject(
        Company $company,
        User $creator,
        string $code
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Construction Project',
            'code' => $code,
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
        ]);
    }

    private function createCompanyMembership(
        Company $company,
        User $user,
        string $status = 'active'
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => $status,
            'joined_at' => now(),
        ]);
    }

    private function createProjectMembership(
        Company $company,
        Project $project,
        User $user,
        string $status = 'active'
    ): ProjectMembership {
        $companyMembership = CompanyMembership::firstOrCreate(
            [
                'company_id' => $company->id,
                'user_id' => $user->id,
            ],
            [
                'membership_status' => 'active',
                'joined_at' => now(),
            ]
        );

        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => $status,
            'joined_at' => now(),
        ]);
    }

    private function createPermission(string $slug): Permission
    {
        return Permission::create([
            'name' => 'Test Permission',
            'slug' => $slug,
            'module' => 'testing',
            'is_active' => true,
        ]);
    }

    private function createCompanyRole(
        Company $company,
        Permission $permission
    ): Role {
        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Company Manager',
            'slug' => 'company-manager',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        return $role;
    }

    private function createProjectRole(
        Company $company,
        Project $project,
        Permission $permission,
        string $slug = 'project-manager'
    ): Role {
        $role = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Project Manager',
            'slug' => $slug,
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        return $role;
    }

    public function test_user_with_company_permission_is_authorized(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership($company, $user);

        $permission = $this->createPermission('projects.create');

        $role = $this->createCompanyRole($company, $permission);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);

        $this->assertTrue(
            $this->permissionService->userCanInCompany(
                $user,
                $company,
                'projects.create'
            )
        );
    }

    public function test_user_without_company_permission_is_denied(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->createCompanyMembership($company, $user);

        $this->assertFalse(
            $this->permissionService->userCanInCompany(
                $user,
                $company,
                'projects.delete'
            )
        );
    }

    public function test_user_with_project_permission_is_authorized(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $project = $this->createProject($company, $owner, 'PRJ-001');

        $membership = $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        $permission = $this->createPermission('drawings.upload');

        $role = $this->createProjectRole(
            $company,
            $project,
            $permission
        );

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $this->assertTrue(
            $this->permissionService->userCanInProject(
                $member,
                $project,
                'drawings.upload'
            )
        );
    }

    public function test_project_permission_does_not_transfer_between_projects(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $projectA = $this->createProject($company, $owner, 'PRJ-001');
        $projectB = $this->createProject($company, $owner, 'PRJ-002');

        $membershipA = $this->createProjectMembership(
            $company,
            $projectA,
            $member
        );

        $this->createProjectMembership(
            $company,
            $projectB,
            $member
        );

        $permission = $this->createPermission('drawings.upload');

        $role = $this->createProjectRole(
            $company,
            $projectA,
            $permission
        );

        $membershipA->roles()->attach($role->id, [
            'project_id' => $projectA->id,
            'company_id' => $company->id,
        ]);

        $this->assertFalse(
            $this->permissionService->userCanInProject(
                $member,
                $projectB,
                'drawings.upload'
            )
        );
    }

    public function test_suspended_company_membership_is_denied(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership(
            $company,
            $user,
            'suspended'
        );

        $permission = $this->createPermission('projects.create');

        $role = $this->createCompanyRole($company, $permission);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);

        $this->assertFalse(
            $this->permissionService->userCanInCompany(
                $user,
                $company,
                'projects.create'
            )
        );
    }

    public function test_suspended_project_membership_is_denied(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $project = $this->createProject($company, $owner, 'PRJ-001');

        $membership = $this->createProjectMembership(
            $company,
            $project,
            $member,
            'suspended'
        );

        $permission = $this->createPermission('drawings.upload');

        $role = $this->createProjectRole(
            $company,
            $project,
            $permission
        );

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $this->assertFalse(
            $this->permissionService->userCanInProject(
                $member,
                $project,
                'drawings.upload'
            )
        );
    }

    public function test_inactive_role_is_denied(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $project = $this->createProject($company, $owner, 'PRJ-001');

        $membership = $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        $permission = $this->createPermission('drawings.upload');

        $role = $this->createProjectRole(
            $company,
            $project,
            $permission
        );

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $role->update(['is_active' => false]);

        $this->assertFalse(
            $this->permissionService->userCanInProject(
                $member,
                $project,
                'drawings.upload'
            )
        );
    }

    public function test_inactive_permission_is_denied(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $project = $this->createProject($company, $owner, 'PRJ-001');

        $membership = $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        $permission = $this->createPermission('drawings.upload');

        $role = $this->createProjectRole(
            $company,
            $project,
            $permission
        );

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        $permission->update(['is_active' => false]);

        $this->assertFalse(
            $this->permissionService->userCanInProject(
                $member,
                $project,
                'drawings.upload'
            )
        );
    }
}