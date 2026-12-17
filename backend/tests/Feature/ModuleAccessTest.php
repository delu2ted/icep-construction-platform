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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ABC Construction Ltd',
            'slug' => 'abc-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createCompanyMembership(
        Company $company,
        User $user
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function createProject(
        Company $company,
        User $user
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $user->id,
            'name' => 'Kigali Commercial Complex',
            'code' => 'KCC-001',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
        ]);
    }

    private function createProjectMembership(
        Project $project,
        Company $company,
        User $user,
        CompanyMembership $companyMembership
    ): ProjectMembership {
        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function assignProjectPermissions(
        Company $company,
        Project $project,
        ProjectMembership $membership,
        array $permissionSlugs
    ): Role {
        $role = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Project Administrator',
            'slug' => 'project-administrator',
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $permissionIds = [];

        foreach ($permissionSlugs as $slug) {
            $permission = Permission::create([
                'name' => ucfirst(str_replace('.', ' ', $slug)),
                'slug' => $slug,
                'module' => explode('.', $slug)[0],
                'is_active' => true,
            ]);

            $permissionIds[] = $permission->id;
        }

        $role->permissions()->sync($permissionIds);

        $membership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        return $role;
    }

    public function test_project_administrator_can_access_assigned_modules(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);
        $companyMembership = $this->createCompanyMembership(
            $company,
            $user
        );

        $project = $this->createProject($company, $user);

        $projectMembership = $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership
        );

        $this->assignProjectPermissions(
            $company,
            $project,
            $projectMembership,
            [
                'projects.view',
                'documents.view',
                'engineering.view',
            ]
        );

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/modules', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.context.company_id', $company->id)
            ->assertJsonPath('data.context.project_id', $project->id)
            ->assertJsonFragment(['key' => 'workspace'])
            ->assertJsonFragment(['key' => 'documents'])
            ->assertJsonFragment(['key' => 'engineering'])
            ->assertJsonMissing(['key' => 'finance']);
    }

    public function test_user_without_professional_permission_cannot_see_module(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);
        $companyMembership = $this->createCompanyMembership(
            $company,
            $user
        );

        $project = $this->createProject($company, $user);

        $projectMembership = $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership
        );

        $this->assignProjectPermissions(
            $company,
            $project,
            $projectMembership,
            ['projects.view']
        );

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/modules', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertOk()
            ->assertJsonFragment(['key' => 'workspace'])
            ->assertJsonMissing(['key' => 'engineering'])
            ->assertJsonMissing(['key' => 'quantity_surveying'])
            ->assertJsonMissing(['key' => 'inventory']);
    }

    public function test_company_permission_does_not_grant_project_module_access(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);
        $companyMembership = $this->createCompanyMembership(
            $company,
            $user
        );

        $project = $this->createProject($company, $user);

        $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership
        );

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Project Creator',
            'slug' => 'project-creator',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $permission = Permission::create([
            'name' => 'Create Projects',
            'slug' => 'projects.create',
            'module' => 'projects',
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $companyMembership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/modules', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertOk()
            ->assertJsonFragment(['key' => 'projects'])
            ->assertJsonMissing(['key' => 'workspace'])
            ->assertJsonMissing(['key' => 'engineering']);
    }

    public function test_archived_project_cannot_be_used_to_access_modules(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);
        $companyMembership = $this->createCompanyMembership(
            $company,
            $user
        );

        $project = $this->createProject($company, $user);

        $projectMembership = $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership
        );

        $this->assignProjectPermissions(
            $company,
            $project,
            $projectMembership,
            ['projects.view', 'engineering.view']
        );

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/modules', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_modules(): void
    {
        $response = $this->getJson('/api/v1/modules');

        $response->assertUnauthorized();
    }
}