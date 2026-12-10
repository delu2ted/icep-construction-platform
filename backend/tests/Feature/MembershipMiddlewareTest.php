<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MembershipMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Temporary routes used only for middleware testing.
        Route::middleware('company.member')
            ->get('/_test/companies/{company}', function () {
                return response()->json(['message' => 'Company access granted']);
            });

        Route::middleware('project.member')
            ->get('/_test/companies/{company}/projects/{project}', function () {
                return response()->json(['message' => 'Project access granted']);
            });
    }

    private function createCompany(User $user, string $status = 'active'): Company
    {
        return Company::create([
            'name' => 'Test Construction Company',
            'slug' => 'test-company-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => $status,
            'created_by' => $user->id,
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

    private function createProject(Company $company, User $creator): Project
    {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Test Construction Project',
            'code' => 'TEST-' . uniqid(),
            'project_type' => 'building',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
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

    // -----------------------------------------
    // COMPANY MIDDLEWARE TESTS
    // -----------------------------------------

    public function test_active_company_member_can_access_company(): void
    {
        $user = User::factory()->create();
        $company = $this->createCompany($user);

        $this->createCompanyMembership($company, $user);

        $this->actingAs($user)
            ->get("/_test/companies/{$company->id}")
            ->assertOk()
            ->assertJson([
                'message' => 'Company access granted',
            ]);
    }

    public function test_user_without_company_membership_is_denied(): void
    {
        $user = User::factory()->create();
        $company = $this->createCompany($user);

        $this->actingAs($user)
            ->get("/_test/companies/{$company->id}")
            ->assertForbidden();
    }

    public function test_suspended_company_member_is_denied(): void
    {
        $user = User::factory()->create();
        $company = $this->createCompany($user);

        $this->createCompanyMembership(
            $company,
            $user,
            'suspended'
        );

        $this->actingAs($user)
            ->get("/_test/companies/{$company->id}")
            ->assertForbidden();
    }

    public function test_inactive_company_is_denied(): void
    {
        $user = User::factory()->create();
        $company = $this->createCompany($user, 'inactive');

        $this->createCompanyMembership($company, $user);

        $this->actingAs($user)
            ->get("/_test/companies/{$company->id}")
            ->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_company(): void
    {
        $user = User::factory()->create();
        $company = $this->createCompany($user);

        $this->get("/_test/companies/{$company->id}")
            ->assertUnauthorized();
    }

    // -----------------------------------------
    // PROJECT MIDDLEWARE TESTS
    // -----------------------------------------

    public function test_active_project_member_can_access_project(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        $this->actingAs($member)
            ->get("/_test/companies/{$company->id}/projects/{$project->id}")
            ->assertOk()
            ->assertJson([
                'message' => 'Project access granted',
            ]);
    }

    public function test_user_without_project_membership_is_denied(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->createCompanyMembership($company, $user);

        $this->actingAs($user)
            ->get("/_test/companies/{$company->id}/projects/{$project->id}")
            ->assertForbidden();
    }

    public function test_suspended_project_member_is_denied(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->createProjectMembership(
            $company,
            $project,
            $member,
            'suspended'
        );

        $this->actingAs($member)
            ->get("/_test/companies/{$company->id}/projects/{$project->id}")
            ->assertForbidden();
    }

    public function test_suspended_company_member_cannot_access_project(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        CompanyMembership::where('company_id', $company->id)
            ->where('user_id', $member->id)
            ->update([
                'membership_status' => 'suspended',
            ]);

        $this->actingAs($member)
            ->get("/_test/companies/{$company->id}/projects/{$project->id}")
            ->assertForbidden();
    }

    public function test_project_cannot_be_accessed_through_wrong_company(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $companyA = $this->createCompany($owner);
        $companyB = $this->createCompany(
            User::factory()->create()
        );

        $project = $this->createProject($companyA, $owner);

        $this->createProjectMembership(
            $companyA,
            $project,
            $member
        );

        $this->actingAs($member)
            ->get("/_test/companies/{$companyB->id}/projects/{$project->id}")
            ->assertNotFound();
    }

    public function test_unauthenticated_user_cannot_access_project(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->get("/_test/companies/{$company->id}/projects/{$project->id}")
            ->assertUnauthorized();
    }
}