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

class ProjectCreationTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user, string $name = 'ABC Construction'): Company
    {
        return Company::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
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

    private function grantProjectCreationPermission(
        Company $company,
        CompanyMembership $membership
    ): void {
        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.create'],
            [
                'name' => 'Create Project',
                'module' => 'projects',
                'is_active' => true,
            ]
        );

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager-' . uniqid(),
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);
    }

    private function projectData(string $code = 'PRJ-001'): array
    {
        return [
            'name' => 'Kigali Office Construction',
            'code' => $code,
            'description' => 'Construction of a commercial office building.',
            'project_type' => 'Commercial',
            'client_name' => 'ABC Client',
            'location' => 'Kigali, Rwanda',
            'status' => 'active',
            'start_date' => '2026-12-15',
            'expected_end_date' => '2027-12-15',
        ];
    }

    public function test_authorized_company_member_can_create_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership($company, $user);

        $this->grantProjectCreationPermission($company, $membership);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData()
        );

        $response->assertCreated()
            ->assertJsonPath('message', 'Project created successfully.')
            ->assertJsonPath('data.name', 'Kigali Office Construction')
            ->assertJsonPath('data.code', 'PRJ-001')
            ->assertJsonPath('data.membership_status', 'active')
            ->assertJsonPath('data.role', 'project-administrator');

        $this->assertDatabaseHas('projects', [
            'company_id' => $company->id,
            'created_by' => $user->id,
            'code' => 'PRJ-001',
        ]);
    }

    public function test_project_creator_automatically_becomes_active_member(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership($company, $user);

        $this->grantProjectCreationPermission($company, $membership);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData()
        );

        $response->assertCreated();

        $projectId = $response->json('data.id');

        $this->assertDatabaseHas('project_memberships', [
            'project_id' => $projectId,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $membership->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_project_creator_receives_administrator_role(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership($company, $user);

        $this->grantProjectCreationPermission($company, $membership);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData()
        );

        $response->assertCreated();

        $projectId = $response->json('data.id');

        $projectMembership = ProjectMembership::where(
            'project_id',
            $projectId
        )->where('user_id', $user->id)->firstOrFail();

        $adminRole = Role::where('project_id', $projectId)
            ->where('slug', 'project-administrator')
            ->firstOrFail();

        $this->assertDatabaseHas('project_membership_roles', [
            'project_membership_id' => $projectMembership->id,
            'role_id' => $adminRole->id,
            'project_id' => $projectId,
            'company_id' => $company->id,
        ]);
    }

    public function test_project_administrator_receives_required_permissions(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership($company, $user);

        $this->grantProjectCreationPermission($company, $membership);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData()
        );

        $response->assertCreated();

        $projectId = $response->json('data.id');

        $adminRole = Role::where('project_id', $projectId)
            ->where('slug', 'project-administrator')
            ->firstOrFail();

        $expectedPermissions = [
            'projects.view',
            'projects.update',
            'projects.delete',
            'projects.members.view',
            'projects.members.invite',
            'projects.members.update',
            'projects.members.remove',
            'projects.status.update',
            'projects.status.reopen',
        ];

        $actualPermissions = $adminRole->permissions()
            ->pluck('slug')
            ->all();

        foreach ($expectedPermissions as $permission) {
            $this->assertContains($permission, $actualPermissions);
        }
    }

    public function test_project_code_must_be_unique_within_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership($company, $user);

        $this->grantProjectCreationPermission($company, $membership);

        Sanctum::actingAs($user);

        $firstResponse = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData('PRJ-001')
        );

        $firstResponse->assertCreated();

        $secondResponse = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData('PRJ-001')
        );

        $secondResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_different_companies_can_use_the_same_project_code(): void
    {
        $user = User::factory()->create();

        $companyA = $this->createCompany($user, 'Company A');
        $companyB = $this->createCompany($user, 'Company B');

        $membershipA = $this->createCompanyMembership($companyA, $user);
        $membershipB = $this->createCompanyMembership($companyB, $user);

        $this->grantProjectCreationPermission($companyA, $membershipA);
        $this->grantProjectCreationPermission($companyB, $membershipB);

        Sanctum::actingAs($user);

        $responseA = $this->postJson(
            "/api/v1/companies/{$companyA->id}/projects",
            $this->projectData('PRJ-001')
        );

        $responseA->assertCreated();

        $responseB = $this->postJson(
            "/api/v1/companies/{$companyB->id}/projects",
            $this->projectData('PRJ-001')
        );

        $responseB->assertCreated();

        $this->assertDatabaseHas('projects', [
            'company_id' => $companyA->id,
            'code' => 'PRJ-001',
        ]);

        $this->assertDatabaseHas('projects', [
            'company_id' => $companyB->id,
            'code' => 'PRJ-001',
        ]);
    }

    public function test_unauthorized_user_cannot_create_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->createCompanyMembership($company, $user);

        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects",
            $this->projectData()
        );

        $response->assertForbidden();
    }
}