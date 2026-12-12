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
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyMemberRemovalTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $creator): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction-' . Str::uuid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }

    private function createMember(
        Company $company,
        User $user,
        string $status = 'active'
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => $status,
            'joined_at' => $status === 'active' ? now() : null,
            'invited_at' => $status === 'pending' ? now() : null,
        ]);
    }

    private function createCompanyRole(
        Company $company,
        string $name,
        string $slug
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'name' => $name,
            'slug' => $slug,
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    private function createProject(
        Company $company,
        User $creator
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Commercial Tower',
            'code' => 'PRJ-' . Str::random(8),
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
        ]);
    }

    private function grantRemovePermission(
        User $user,
        Company $company
    ): void {
        $membership = $this->createMember($company, $user);

        $permission = Permission::create([
            'name' => 'Remove Company Members',
            'slug' => 'companies.members.remove',
            'module' => 'companies',
            'is_active' => true,
        ]);

        $role = $this->createCompanyRole(
            $company,
            'Company Manager',
            'company-manager'
        );

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);
    }

    private function removeUrl(
        Company $company,
        CompanyMembership $membership
    ): string {
        return "/api/v1/companies/{$company->id}/members/{$membership->id}";
    }

    public function test_authorized_manager_can_remove_active_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Company member permanently removed successfully.'
            );

        $this->assertDatabaseMissing('company_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_authorized_manager_can_remove_suspended_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $member,
            'suspended'
        );

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertOk();

        $this->assertDatabaseMissing('company_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_removing_member_deletes_company_role_assignments(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        $role = $this->createCompanyRole(
            $company,
            'Engineer',
            'engineer'
        );

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertOk();

        $this->assertDatabaseMissing('company_membership_roles', [
            'company_membership_id' => $membership->id,
        ]);
    }

    public function test_removing_member_deletes_project_memberships_and_roles(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        $project = $this->createProject($company, $owner);

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $member->id,
            'company_membership_id' => $membership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $projectRole = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Site Engineer',
            'slug' => 'site-engineer',
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        $projectMembership->roles()->attach($projectRole->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertOk();

        $this->assertDatabaseMissing('project_memberships', [
            'id' => $projectMembership->id,
        ]);

        $this->assertDatabaseMissing('project_membership_roles', [
            'project_membership_id' => $projectMembership->id,
        ]);
    }

    public function test_removing_member_preserves_user_account(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'email' => $member->email,
        ]);
    }

    public function test_company_owner_cannot_be_removed(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $ownerMembership = $this->createMember($company, $owner);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $ownerMembership)
        )->assertForbidden();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $ownerMembership->id,
        ]);
    }

    public function test_pending_invitation_cannot_be_removed_through_member_endpoint(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($manager, $company);

        $membership = $this->createMember(
            $company,
            $invitee,
            'pending'
        );

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertConflict();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
            'membership_status' => 'pending',
        ]);
    }

    public function test_user_without_remove_permission_cannot_remove_member(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->createMember($company, $manager);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_remove_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $membership = $this->createMember($company, $member);

        $this->deleteJson(
            $this->removeUrl($company, $membership)
        )->assertUnauthorized();
    }

    public function test_member_from_another_company_cannot_be_removed(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $companyA = $this->createCompany($ownerA);
        $companyB = $this->createCompany($ownerB);

        $this->grantRemovePermission($manager, $companyA);

        $membership = $this->createMember($companyB, $member);

        Sanctum::actingAs($manager);

        $this->deleteJson(
            $this->removeUrl($companyA, $membership)
        )->assertNotFound();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
        ]);
    }
}