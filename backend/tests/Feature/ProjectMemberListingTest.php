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

class ProjectMemberListingTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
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
            'code' => 'PRJ-' . uniqid(),
            'project_type' => 'Commercial',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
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

    private function createProjectMember(
        Project $project,
        Company $company,
        User $user,
        string $status = 'active'
    ): ProjectMembership {
        $companyMembership = CompanyMembership::where(
            'company_id',
            $company->id
        )->where('user_id', $user->id)->first();

        if (!$companyMembership) {
            $companyMembership = $this->createCompanyMembership(
                $company,
                $user
            );
        }

        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => $status,
            'invited_at' => $status === 'pending' ? now() : null,
            'joined_at' => $status === 'active' ? now() : null,
        ]);
    }

    private function grantViewPermission(
        Project $project,
        Company $company,
        User $user
    ): void {
        $companyMembership = $this->createCompanyMembership(
            $company,
            $user
        );

        $projectMembership = $this->createProjectMember(
            $project,
            $company,
            $user
        );

        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.members.view'],
            [
                'name' => 'View Project Members',
                'module' => 'projects',
                'is_active' => true,
            ]
        );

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

    public function test_authorized_user_can_list_project_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantViewPermission($project, $company, $owner);

        $john = User::factory()->create([
            'name' => 'John Engineer',
            'email' => 'john@example.com',
        ]);

        $mary = User::factory()->create([
            'name' => 'Mary Architect',
            'email' => 'mary@example.com',
        ]);

        $this->createProjectMember($project, $company, $john);
        $this->createProjectMember($project, $company, $mary, 'pending');

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members"
        );

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment([
                'name' => 'John Engineer',
                'email' => 'john@example.com',
            ])
            ->assertJsonFragment([
                'name' => 'Mary Architect',
                'email' => 'mary@example.com',
            ]);
    }

    public function test_project_members_can_be_filtered_by_status(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantViewPermission($project, $company, $owner);

        $active = User::factory()->create([
            'name' => 'Active Engineer',
        ]);

        $pending = User::factory()->create([
            'name' => 'Pending Engineer',
        ]);

        $this->createProjectMember($project, $company, $active, 'active');
        $this->createProjectMember($project, $company, $pending, 'pending');

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members?status=pending"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Pending Engineer',
            ])
            ->assertJsonMissing([
                'name' => 'Active Engineer',
            ]);
    }

    public function test_project_members_can_be_searched_by_name_or_email(): void
    {
        $owner = User::factory()->create([
            'name' => 'Project Owner',
            'email' => 'owner@example.com',
        ]);

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantViewPermission($project, $company, $owner);

        $john = User::factory()->create([
            'name' => 'John Engineer',
            'email' => 'john@example.com',
        ]);

        $mary = User::factory()->create([
            'name' => 'Mary Architect',
            'email' => 'mary@example.com',
        ]);

        $this->createProjectMember($project, $company, $john);
        $this->createProjectMember($project, $company, $mary);

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members?search=john"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'John Engineer',
            ]);
    }

    public function test_user_without_view_permission_cannot_list_project_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->createProjectMember($project, $company, $owner);

        Sanctum::actingAs($owner);

        $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members"
        )->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_list_project_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members"
        )->assertUnauthorized();
    }

    public function test_members_from_another_project_are_not_returned(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $projectA = $this->createProject($company, $owner);
        $projectB = $this->createProject($company, $owner);

        $this->grantViewPermission($projectA, $company, $owner);

        $external = User::factory()->create([
            'name' => 'External Engineer',
            'email' => 'external@example.com',
        ]);

        $this->createProjectMember($projectB, $company, $external);

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$projectA->id}/members"
        );

        $response->assertOk()
            ->assertJsonMissing([
                'name' => 'External Engineer',
            ]);
    }

    public function test_project_members_are_paginated(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantViewPermission($project, $company, $owner);

        for ($i = 1; $i <= 20; $i++) {
            $user = User::factory()->create();

            $this->createProjectMember($project, $company, $user);
        }

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members?per_page=10"
        );

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_project_cannot_be_accessed_through_wrong_company(): void
    {
        $owner = User::factory()->create();

        $companyA = $this->createCompany($owner);

        $companyB = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company-' . uniqid(),
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'status' => 'active',
            'created_by' => $owner->id,
        ]);

        $project = $this->createProject($companyB, $owner);

        $this->grantViewPermission($project, $companyB, $owner);

        Sanctum::actingAs($owner);

        $this->getJson(
            "/api/v1/companies/{$companyA->id}/projects/{$project->id}/members"
        )->assertForbidden();
    }
}