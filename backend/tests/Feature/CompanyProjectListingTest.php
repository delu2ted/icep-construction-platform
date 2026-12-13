<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyProjectListingTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user, string $name, string $status = 'active'): Company
    {
        return Company::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => $status,
            'created_by' => $user->id,
        ]);
    }

    private function createProject(
        Company $company,
        User $creator,
        string $name,
        string $code
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => $name,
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
            'joined_at' => $status === 'active' ? now() : null,
        ]);
    }

    private function createProjectMembership(
        Project $project,
        Company $company,
        User $user,
        CompanyMembership $companyMembership,
        string $status = 'active'
    ): ProjectMembership {
        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => $status,
            'joined_at' => $status === 'active' ? now() : null,
        ]);
    }

    public function test_user_can_list_all_active_companies_they_belong_to(): void
    {
        $user = User::factory()->create();

        $companyA = $this->createCompany($user, 'ABC Construction');
        $companyB = $this->createCompany($user, 'XYZ Engineering');

        $this->createCompanyMembership($companyA, $user);
        $this->createCompanyMembership($companyB, $user);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/companies');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'name' => 'ABC Construction',
            ])
            ->assertJsonFragment([
                'name' => 'XYZ Engineering',
            ]);
    }

    public function test_suspended_and_pending_memberships_are_excluded_from_company_list(): void
    {
        $user = User::factory()->create();

        $activeCompany = $this->createCompany($user, 'Active Company');
        $suspendedCompany = $this->createCompany($user, 'Suspended Company');
        $pendingCompany = $this->createCompany($user, 'Pending Company');

        $this->createCompanyMembership($activeCompany, $user, 'active');
        $this->createCompanyMembership($suspendedCompany, $user, 'suspended');
        $this->createCompanyMembership($pendingCompany, $user, 'pending');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/companies');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Active Company',
            ])
            ->assertJsonMissing([
                'name' => 'Suspended Company',
            ])
            ->assertJsonMissing([
                'name' => 'Pending Company',
            ]);
    }

    public function test_inactive_companies_are_excluded_from_company_list(): void
    {
        $user = User::factory()->create();

        $activeCompany = $this->createCompany($user, 'Active Company');
        $inactiveCompany = $this->createCompany($user, 'Inactive Company', 'inactive');

        $this->createCompanyMembership($activeCompany, $user);
        $this->createCompanyMembership($inactiveCompany, $user);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/companies');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Active Company',
            ])
            ->assertJsonMissing([
                'name' => 'Inactive Company',
            ]);
    }

    public function test_unauthenticated_user_cannot_list_companies(): void
    {
        $response = $this->getJson('/api/v1/companies');

        $response->assertUnauthorized();
    }

    public function test_user_can_list_only_projects_they_belong_to(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $projectA = $this->createProject(
            $company,
            $owner,
            'Commercial Tower',
            'PRJ-001'
        );

        $projectB = $this->createProject(
            $company,
            $owner,
            'Residential Apartments',
            'PRJ-002'
        );

        $companyMembership = $this->createCompanyMembership($company, $member);

        $this->createProjectMembership(
            $projectA,
            $company,
            $member,
            $companyMembership
        );

        Sanctum::actingAs($member);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Commercial Tower',
                'code' => 'PRJ-001',
            ])
            ->assertJsonMissing([
                'name' => 'Residential Apartments',
            ]);
    }

    public function test_suspended_project_membership_is_excluded(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $project = $this->createProject(
            $company,
            $owner,
            'Commercial Tower',
            'PRJ-001'
        );

        $companyMembership = $this->createCompanyMembership($company, $member);

        $this->createProjectMembership(
            $project,
            $company,
            $member,
            $companyMembership,
            'suspended'
        );

        Sanctum::actingAs($member);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_company_member_without_project_membership_gets_empty_project_list(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $this->createProject(
            $company,
            $owner,
            'Commercial Tower',
            'PRJ-001'
        );

        $this->createCompanyMembership($company, $member);

        Sanctum::actingAs($member);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_user_cannot_list_projects_from_another_company(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $this->createProject(
            $company,
            $owner,
            'Commercial Tower',
            'PRJ-001'
        );

        Sanctum::actingAs($member);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $response->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_list_company_projects(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $response->assertUnauthorized();
    }

    public function test_archived_projects_are_excluded_and_restored_projects_reappear(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $activeProject = $this->createProject(
            $company,
            $owner,
            'Active Project',
            'PRJ-001'
        );

        $archivedProject = $this->createProject(
            $company,
            $owner,
            'Archived Project',
            'PRJ-002'
        );

        $archivedProject->update([
            'archived_at' => now(),
            'archived_by' => $owner->id,
        ]);

        $companyMembership = $this->createCompanyMembership($company, $member);

        $this->createProjectMembership(
            $activeProject,
            $company,
            $member,
            $companyMembership
        );

        $this->createProjectMembership(
            $archivedProject,
            $company,
            $member,
            $companyMembership
        );

        Sanctum::actingAs($member);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Active Project',
            ])
            ->assertJsonMissing([
                'name' => 'Archived Project',
            ]);

        $archivedProject->update([
            'archived_at' => null,
            'archived_by' => null,
        ]);

        $restoredResponse = $this->getJson(
            "/api/v1/companies/{$company->id}/projects"
        );

        $restoredResponse->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'name' => 'Active Project',
            ])
            ->assertJsonFragment([
                'name' => 'Archived Project',
            ]);
    }
}