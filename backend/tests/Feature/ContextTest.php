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

class ContextTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(
        User $user,
        string $name,
        string $status = 'active'
    ): Company {
        return Company::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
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

    public function test_authenticated_user_can_retrieve_empty_context(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/context');

        $response->assertOk()
            ->assertExactJson([
                'data' => [
                    'company' => null,
                    'project' => null,
                ],
            ]);
    }

    public function test_user_can_retrieve_valid_company_context(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user, 'ABC Construction');

        $this->createCompanyMembership($company, $user);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $company->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.company.name', 'ABC Construction')
            ->assertJsonPath('data.company.currency', 'RWF')
            ->assertJsonPath('data.project', null);
    }

    public function test_user_can_retrieve_valid_project_context(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $project = $this->createProject(
            $company,
            $owner,
            'Kigali Commercial Complex',
            'KCC-001'
        );

        $companyMembership = $this->createCompanyMembership(
            $company,
            $member
        );

        $this->createProjectMembership(
            $project,
            $company,
            $member,
            $companyMembership
        );

        Sanctum::actingAs($member);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.project.id', $project->id)
            ->assertJsonPath(
                'data.project.name',
                'Kigali Commercial Complex'
            );
    }

    public function test_invalid_company_id_is_rejected(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => 'invalid-company-id',
        ]);

        $response->assertNotFound();
    }

    public function test_inactive_company_context_is_rejected(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany(
            $user,
            'Inactive Company',
            'inactive'
        );

        $this->createCompanyMembership($company, $user);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $company->id,
        ]);

        $response->assertForbidden();
    }

    public function test_user_without_company_membership_is_denied(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        Sanctum::actingAs($member);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $company->id,
        ]);

        $response->assertForbidden();
    }

    public function test_project_context_requires_company_context(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Project-ID' => 'some-project-id',
        ]);

        $response->assertUnprocessable();
    }

    public function test_project_from_another_company_is_not_found(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $companyA = $this->createCompany($owner, 'Company A');
        $companyB = $this->createCompany($owner, 'Company B');

        $project = $this->createProject(
            $companyB,
            $owner,
            'Company B Project',
            'PRJ-001'
        );

        $membership = $this->createCompanyMembership(
            $companyA,
            $member
        );

        Sanctum::actingAs($member);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $companyA->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertNotFound();
    }

    public function test_user_without_project_membership_is_denied(): void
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

        $this->createCompanyMembership($company, $member);

        Sanctum::actingAs($member);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertForbidden();
    }

    public function test_suspended_project_membership_is_denied(): void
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

        $companyMembership = $this->createCompanyMembership(
            $company,
            $member
        );

        $this->createProjectMembership(
            $project,
            $company,
            $member,
            $companyMembership,
            'suspended'
        );

        Sanctum::actingAs($member);

        $response = $this->getJson('/api/v1/context', [
            'X-ICEP-Company-ID' => $company->id,
            'X-ICEP-Project-ID' => $project->id,
        ]);

        $response->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_retrieve_context(): void
    {
        $response = $this->getJson('/api/v1/context');

        $response->assertUnauthorized();
    }

    public function test_user_can_select_an_authorized_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user, 'Company A');
        $this->createCompanyMembership($company, $user);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/company', [
            'company_id' => $company->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.company.name', $company->name)
            ->assertJsonPath('data.project', null);
    }

    public function test_user_cannot_select_a_company_without_membership(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();

        $company = $this->createCompany($owner, 'Company B');

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/company', [
            'company_id' => $company->id,
        ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_select_an_inactive_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany(
            $user, 
            'Inactive Company', 
            'inactive');

        $this->createCompanyMembership($company, $user);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/company', [
            'company_id' => $company->id,
        ]);

        $response->assertForbidden();
    }

    public function test_company_selection_requires_a_valid_uuid(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/company', [
            'company_id' => 'invalid-company-id',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');
    }

    public function test_user_can_select_an_authorized_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user, 'Company A');

        $companyMembership = $this->createCompanyMembership($company, $user);

        $project = $this->createProject(
            $company,
            $user,
            'Project A',
            'PROJ-A'
        );

        $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership
        );

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/project', [
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.project.id', $project->id)
            ->assertJsonPath('data.project.name', $project->name);
    }

    public function test_user_cannot_select_project_without_company_membership(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();

        $company = $this->createCompany($owner, 'Company B');

        $companyMembership = $this->createCompanyMembership($company, $owner);

        $project = $this->createProject(
            $company,
            $owner,
            'Project B',
            'PROJ-B'
        );

        $this->createProjectMembership(
            $project,
            $company,
            $owner,
            $companyMembership
        );

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/project', [
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_select_project_from_another_company(): void
    {
        $user = User::factory()->create();

        $companyA = $this->createCompany($user, 'Company A');
        $this->createCompanyMembership($companyA, $user);

        $companyB = $this->createCompany($user, 'Company B');

        $companyMembershipB = $this->createCompanyMembership($companyB, $user);

        $projectB = $this->createProject(
            $companyB,
            $user,
            'Project B',
            'PROJ-C'
        );

        $this->createProjectMembership(
            $projectB,
            $companyB,
            $user,
            $companyMembershipB
        );

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/project', [
            'company_id' => $companyA->id,
            'project_id' => $projectB->id,
        ]);

        $response->assertNotFound();
    }

    public function test_user_cannot_select_project_with_suspended_membership(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user, 'Company C');

        $companyMembership = $this->createCompanyMembership($company, $user);

        $project = $this->createProject(
            $company,
            $user,
            'Project C',
            'PROJ-D'
        );

        $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership,
            'suspended'
        );

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/project', [
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_select_an_archived_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user, 'Company A');

        $companyMembership = $this->createCompanyMembership(
            $company,
            $user
        );

        $project = $this->createProject(
            $company,
            $user,
            'Archived Project',
            'ARCH-001'
        );

        $this->createProjectMembership(
            $project,
            $company,
            $user,
            $companyMembership
        );

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/project', [
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);

        $response->assertForbidden();
    }

    public function test_project_selection_requires_valid_uuids(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/context/project', [
            'company_id' => 'invalid-company-id',
            'project_id' => 'invalid-project-id',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'company_id',
                'project_id',
            ]);
    }
}