<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMembershipTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user, string $name): Company
    {
        return Company::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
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
        User $user
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    public function test_company_can_have_multiple_projects(): void
    {
        $owner = User::factory()->create();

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

        $this->assertCount(2, $company->fresh()->projects);

        $this->assertEquals($company->id, $projectA->company_id);
        $this->assertEquals($company->id, $projectB->company_id);
    }

    public function test_project_can_have_multiple_members(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner, 'ABC Construction');

        $project = $this->createProject(
            $company,
            $owner,
            'Kigali Commercial Tower',
            'PRJ-001'
        );

        $ownerMembership = $this->createCompanyMembership(
            $company,
            $owner
        );

        $memberMembership = $this->createCompanyMembership(
            $company,
            $member
        );

        ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'company_membership_id' => $ownerMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $memberMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $this->assertCount(2, $project->fresh()->memberships);
        $this->assertCount(2, $project->fresh()->users);
    }

    public function test_user_can_participate_in_multiple_projects(): void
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

        $companyMembership = $this->createCompanyMembership(
            $company,
            $member
        );

        foreach ([$projectA, $projectB] as $project) {
            ProjectMembership::create([
                'project_id' => $project->id,
                'company_id' => $company->id,
                'user_id' => $member->id,
                'company_membership_id' => $companyMembership->id,
                'membership_status' => 'active',
                'joined_at' => now(),
            ]);
        }

        $this->assertCount(2, $member->fresh()->projects);
        $this->assertCount(2, $member->fresh()->projectMemberships);
    }

    public function test_project_membership_retrieves_company_membership(): void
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

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $this->assertEquals(
            $companyMembership->id,
            $projectMembership->companyMembership->id
        );

        $this->assertEquals(
            $member->id,
            $projectMembership->user->id
        );

        $this->assertEquals(
            $project->id,
            $projectMembership->project->id
        );
    }

    public function test_user_cannot_join_project_using_another_company_membership(): void
    {
        $ownerA = User::factory()->create();
        $userB = User::factory()->create();

        $companyA = $this->createCompany($ownerA, 'Company A');
        $companyB = $this->createCompany($userB, 'Company B');

        $projectA = $this->createProject(
            $companyA,
            $ownerA,
            'Company A Project',
            'PRJ-001'
        );

        $membershipB = $this->createCompanyMembership(
            $companyB,
            $userB
        );

        $this->expectException(QueryException::class);

        ProjectMembership::create([
            'project_id' => $projectA->id,
            'company_id' => $companyA->id,
            'user_id' => $userB->id,
            'company_membership_id' => $membershipB->id,
            'membership_status' => 'active',
        ]);
    }

    public function test_duplicate_project_membership_is_prevented(): void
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

        $data = [
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
        ];

        ProjectMembership::create($data);

        $this->expectException(QueryException::class);

        ProjectMembership::create($data);
    }
}