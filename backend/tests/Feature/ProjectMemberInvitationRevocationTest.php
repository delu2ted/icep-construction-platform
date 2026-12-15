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

class ProjectMemberInvitationRevocationTest extends TestCase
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

    private function grantRemovePermission(
        Company $company,
        Project $project,
        User $user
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

        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.members.remove'],
            [
                'name' => 'Remove Project Members',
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

    private function createInvitation(
        Project $project,
        Company $company,
        User $invitee
    ): ProjectMembership {
        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'pending',
            'invited_at' => now(),
        ]);
    }

    public function test_authorized_user_can_revoke_pending_project_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantRemovePermission($company, $project, $owner);

        $membership = $this->createInvitation(
            $project,
            $company,
            $invitee
        );

        Sanctum::actingAs($owner);

        $response = $this->deleteJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/invitation"
        );

        $response->assertOk();

        $this->assertDatabaseMissing('project_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_user_without_remove_permission_cannot_revoke_project_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'membership_status' => 'active',
        ]);

        ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
        ]);

        $membership = $this->createInvitation(
            $project,
            $company,
            $invitee
        );

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/invitation"
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_active_project_membership_cannot_be_revoked_as_invitation(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantRemovePermission($company, $project, $owner);

        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $member->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $membership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/invitation"
        )->assertConflict();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_invitation_from_another_project_cannot_be_revoked(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $projectA = $this->createProject($company, $owner);
        $projectB = $this->createProject($company, $owner);

        $this->grantRemovePermission($company, $projectA, $owner);

        $membership = $this->createInvitation(
            $projectB,
            $company,
            $invitee
        );

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/projects/{$projectA->id}/members/{$membership->id}/invitation"
        )->assertNotFound();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_archived_project_invitation_cannot_be_revoked(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $this->grantRemovePermission($company, $project, $owner);

        $membership = $this->createInvitation(
            $project,
            $company,
            $invitee
        );

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $owner->id,
        ]);

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/invitation"
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'pending',
        ]);
    }

    public function test_unauthenticated_user_cannot_revoke_project_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);
        $project = $this->createProject($company, $owner);

        $membership = $this->createInvitation(
            $project,
            $company,
            $invitee
        );

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/invitation"
        )->assertUnauthorized();
    }
}