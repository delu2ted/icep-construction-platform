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

class ProjectUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ABC Construction',
            'slug' => 'abc-construction-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createProject(Company $company, User $creator): Project
    {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Original Project',
            'code' => 'PRJ-001',
            'description' => 'Original description.',
            'project_type' => 'Commercial',
            'client_name' => 'Original Client',
            'location' => 'Kigali',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'draft',
            'start_date' => '2026-12-15',
            'expected_end_date' => '2027-12-15',
        ]);
    }

    private function assignProjectPermission(
        Company $company,
        Project $project,
        User $user,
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

        $permission = Permission::create([
            'name' => 'Update Project',
            'slug' => $permissionSlug,
            'module' => 'projects',
            'is_active' => true,
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager-' . uniqid(),
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $projectMembership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_authorized_project_member_can_update_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'name' => 'Updated Construction Project',
                'description' => 'Updated project description.',
                'location' => 'Kigali, Rwanda',
            ]
        );

        $response->assertOk()
            ->assertJsonPath(
                'message',
                'Project updated successfully.'
            )
            ->assertJsonPath(
                'data.name',
                'Updated Construction Project'
            )
            ->assertJsonPath(
                'data.location',
                'Kigali, Rwanda'
            );

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Construction Project',
            'location' => 'Kigali, Rwanda',
        ]);
    }

    public function test_user_without_update_permission_cannot_update_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.view'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'name' => 'Unauthorized Update',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Project',
        ]);
    }

    public function test_project_code_must_be_unique_within_company(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);

        $project = $this->createProject($company, $creator);

        Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Second Project',
            'code' => 'PRJ-002',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'draft',
        ]);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'code' => 'PRJ-002',
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_project_can_keep_its_existing_code(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'code' => 'PRJ-001',
            ]
        );

        $response->assertOk();
    }

    public function test_project_status_cannot_be_changed_through_general_update_endpoint(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'status' => 'active',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'draft',
        ]);
    }
    
    public function test_invalid_dates_are_rejected(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'start_date' => 'not-a-date',
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date']);
    }

    public function test_partial_update_preserves_unspecified_fields(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'name' => 'New Project Name',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'New Project Name',
            'code' => 'PRJ-001',
            'description' => 'Original description.',
            'location' => 'Kigali',
        ]);
    }

    public function test_project_creator_and_company_cannot_be_changed(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();
        $anotherCreator = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermission(
            $company,
            $project,
            $user,
            'projects.update'
        );

        Sanctum::actingAs($user);

        $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'created_by' => $anotherCreator->id,
                'company_id' => Company::create([
                    'name' => 'Another Company',
                    'slug' => 'another-company-' . uniqid(),
                    'country_code' => 'RW',
                    'default_currency' => 'RWF',
                    'status' => 'active',
                    'created_by' => $anotherCreator->id,
                ])->id,
            ]
        )->assertOk();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'created_by' => $creator->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_update_project(): void
    {
        $creator = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}",
            [
                'name' => 'Unauthorized Update',
            ]
        );

        $response->assertUnauthorized();
    }
}