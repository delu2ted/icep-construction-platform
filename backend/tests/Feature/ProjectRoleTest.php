<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectRoleTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ABC Construction',
            'slug' => 'abc-construction',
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

    private function createProjectMembership(
        Company $company,
        Project $project,
        User $user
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
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function createProjectRole(
        Company $company,
        Project $project,
        string $name,
        string $slug
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => $name,
            'slug' => $slug,
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    public function test_project_member_can_have_multiple_project_roles(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $project = $this->createProject(
            $company,
            $owner,
            'Commercial Tower',
            'PRJ-001'
        );

        $membership = $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        $managerRole = $this->createProjectRole(
            $company,
            $project,
            'Project Manager',
            'project-manager'
        );

        $engineerRole = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer',
            'site-engineer'
        );

        $membership->roles()->attach([
            $managerRole->id => [
                'project_id' => $project->id,
                'company_id' => $company->id,
            ],
            $engineerRole->id => [
                'project_id' => $project->id,
                'company_id' => $company->id,
            ],
        ]);

        $this->assertCount(2, $membership->fresh()->roles);

        $this->assertEquals(
            $project->id,
            $managerRole->fresh()->project->id
        );
    }

    public function test_user_can_have_different_roles_in_different_projects(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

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

        $membershipA = $this->createProjectMembership(
            $company,
            $projectA,
            $member
        );

        $membershipB = $this->createProjectMembership(
            $company,
            $projectB,
            $member
        );

        $managerRole = $this->createProjectRole(
            $company,
            $projectA,
            'Project Manager',
            'project-manager'
        );

        $viewerRole = $this->createProjectRole(
            $company,
            $projectB,
            'Project Viewer',
            'project-viewer'
        );

        $membershipA->roles()->attach($managerRole->id, [
            'project_id' => $projectA->id,
            'company_id' => $company->id,
        ]);

        $membershipB->roles()->attach($viewerRole->id, [
            'project_id' => $projectB->id,
            'company_id' => $company->id,
        ]);

        $this->assertEquals(
            'project-manager',
            $membershipA->fresh()->roles->first()->slug
        );

        $this->assertEquals(
            'project-viewer',
            $membershipB->fresh()->roles->first()->slug
        );
    }

    public function test_duplicate_project_role_assignment_is_prevented(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $project = $this->createProject(
            $company,
            $owner,
            'Commercial Tower',
            'PRJ-001'
        );

        $membership = $this->createProjectMembership(
            $company,
            $project,
            $member
        );

        $role = $this->createProjectRole(
            $company,
            $project,
            'Project Manager',
            'project-manager'
        );

        $pivotData = [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ];

        $membership->roles()->attach($role->id, $pivotData);

        $this->expectException(QueryException::class);

        $membership->roles()->attach($role->id, $pivotData);
    }

    public function test_role_from_another_project_cannot_be_assigned(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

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

        $membershipB = $this->createProjectMembership(
            $company,
            $projectB,
            $member
        );

        $roleA = $this->createProjectRole(
            $company,
            $projectA,
            'Project Manager',
            'project-manager'
        );

        $this->expectException(QueryException::class);

        $membershipB->roles()->attach($roleA->id, [
            'project_id' => $projectB->id,
            'company_id' => $company->id,
        ]);
    }
}