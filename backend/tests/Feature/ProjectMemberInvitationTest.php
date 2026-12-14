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

class ProjectMemberInvitationTest extends TestCase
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
        User $user
    ): ProjectMembership {
        $companyMembership = CompanyMembership::where(
            'company_id',
            $company->id
        )->where('user_id', $user->id)->first();

        if (! $companyMembership) {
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
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function createProjectRole(
        Company $company,
        Project $project,
        string $name
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    private function grantInvitePermission(
        Company $company,
        Project $project,
        User $user
    ): void {
        $this->createCompanyMembership($company, $user);

        $projectMembership = $this->createProjectMembership(
            $project,
            $company,
            $user
        );

        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.members.invite'],
            [
                'name' => 'Invite Project Members',
                'module' => 'projects',
                'is_active' => true,
            ]
        );

        $role = $this->createProjectRole(
            $company,
            $project,
            'Project Manager'
        );

        $role->permissions()->attach($permission->id);

        $projectMembership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_authorized_user_can_invite_existing_company_member(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $project, $owner);

        $invitee = User::factory()->create([
            'name' => 'John Engineer',
            'email' => 'john@example.com',
        ]);

        $this->createCompanyMembership($company, $invitee);

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$role->id],
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('data.membership_status', 'pending')
            ->assertJsonPath('data.user.email', 'john@example.com')
            ->assertJsonPath('data.inviter.id', $owner->id);

        $this->assertDatabaseHas('project_memberships', [
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'pending',
            'invited_by' => $owner->id,
        ]);
    }

    public function test_invitation_can_assign_multiple_project_roles(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $project, $owner);

        $invitee = User::factory()->create();

        $this->createCompanyMembership($company, $invitee);

        $engineerRole = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        $supervisorRole = $this->createProjectRole(
            $company,
            $project,
            'Site Supervisor'
        );

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [
                    $engineerRole->id,
                    $supervisorRole->id,
                ],
            ]
        );

        $response->assertCreated()
            ->assertJsonCount(2, 'data.roles');

        $membership = ProjectMembership::where(
            'project_id',
            $project->id
        )->where('user_id', $invitee->id)->firstOrFail();

        $this->assertCount(2, $membership->roles);
    }

    public function test_user_without_invitation_permission_cannot_invite(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->createCompanyMembership($company, $owner);
        $this->createProjectMembership($project, $company, $owner);

        $invitee = User::factory()->create();

        $this->createCompanyMembership($company, $invitee);

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        Sanctum::actingAs($owner);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$role->id],
            ]
        )->assertForbidden();
    }

    public function test_user_without_active_company_membership_cannot_be_invited(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $project, $owner);

        $invitee = User::factory()->create();

        $this->createCompanyMembership(
            $company,
            $invitee,
            'suspended'
        );

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        Sanctum::actingAs($owner);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$role->id],
            ]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseMissing('project_memberships', [
            'project_id' => $project->id,
            'user_id' => $invitee->id,
        ]);
    }

    public function test_duplicate_project_membership_cannot_be_invited(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $project, $owner);

        $invitee = User::factory()->create();

        $this->createCompanyMembership($company, $invitee);
        $this->createProjectMembership($project, $company, $invitee);

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        Sanctum::actingAs($owner);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$role->id],
            ]
        )->assertConflict();
    }

    public function test_role_from_another_project_cannot_be_assigned(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $projectA = $this->createProject($company, $owner);
        $projectB = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $projectA, $owner);

        $invitee = User::factory()->create();

        $this->createCompanyMembership($company, $invitee);

        $foreignRole = $this->createProjectRole(
            $company,
            $projectB,
            'Foreign Project Engineer'
        );

        Sanctum::actingAs($owner);


        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$projectA->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$foreignRole->id],
            ]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('role_ids.0');
    }

    public function test_unauthenticated_user_cannot_invite_project_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $invitee = User::factory()->create();

        $this->createCompanyMembership($company, $invitee);

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$role->id],
            ]
        )->assertUnauthorized();
    }

    public function test_invitation_requires_an_existing_user(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $project, $owner);

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        Sanctum::actingAs($owner);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => 'unknown@example.com',
                'role_ids' => [$role->id],
            ]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_archived_project_cannot_receive_new_invitations(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantInvitePermission($company, $project, $owner);

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $owner->id,
        ]);

        $invitee = User::factory()->create([
            'email' => 'archived-invitee@example.com',
        ]);

        $this->createCompanyMembership($company, $invitee);

        $role = $this->createProjectRole(
            $company,
            $project,
            'Site Engineer'
        );

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members",
            [
                'email' => $invitee->email,
                'role_ids' => [$role->id],
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('project_memberships', [
            'project_id' => $project->id,
            'user_id' => $invitee->id,
        ]);
    }
}