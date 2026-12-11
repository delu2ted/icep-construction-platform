<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Illuminate\Support\Str;

class CompanyMemberRoleUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $creator): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction' .Str::uuid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }

    private function createCompanyRole(
        Company $company,
        string $name = 'Engineer',
        string $slug = 'engineer',
        bool $active = true
    ): Role {
        return Role::create([
            'company_id' => $company->id,
            'name' => $name,
            'slug' => $slug,
            'scope' => 'company',
            'is_system' => false,
            'is_active' => $active,
        ]);
    }

    private function grantUpdatePermission(
        User $user,
        Company $company
    ): void {
        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $permission = Permission::create([
            'name' => 'Update Company Members',
            'slug' => 'companies.members.update',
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

    private function updateUrl(
        Company $company,
        CompanyMembership $membership
    ): string {
        return "/api/v1/companies/{$company->id}/members/{$membership->id}/roles";
    }

    public function test_authorized_user_can_update_member_roles(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $this->grantUpdatePermission($manager, $company);

        $oldRole = $this->createCompanyRole(
            $company,
            'Viewer',
            'viewer'
        );

        $newRole = $this->createCompanyRole(
            $company,
            'Engineer',
            'engineer'
        );

        $membership = $this->createMember($company, $member);

        $membership->roles()->attach($oldRole->id, [
            'company_id' => $company->id,
        ]);

        Sanctum::actingAs($manager);

        $response = $this->putJson(
            $this->updateUrl($company, $membership),
            [
                'role_ids' => [$newRole->id],
            ]
        );

        $response->assertOk()
            ->assertJsonPath(
                'message',
                'Company member roles updated successfully.'
            )
            ->assertJsonPath('data.membership_id', $membership->id)
            ->assertJsonCount(1, 'data.roles')
            ->assertJsonPath('data.roles.0.id', $newRole->id);

        $this->assertDatabaseMissing('company_membership_roles', [
            'company_membership_id' => $membership->id,
            'role_id' => $oldRole->id,
        ]);

        $this->assertDatabaseHas('company_membership_roles', [
            'company_membership_id' => $membership->id,
            'role_id' => $newRole->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_user_without_update_permission_cannot_update_roles(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $this->createMember($company, $manager);

        $role = $this->createCompanyRole($company);

        $membership = $this->createMember($company, $member);

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$role->id]]
        )->assertForbidden();
    }

    public function test_member_from_another_company_cannot_be_updated(): void
    {
        $creatorA = User::factory()->create();
        $creatorB = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $companyA = $this->createCompany($creatorA);

        $companyB = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $creatorB->id,
        ]);

        $this->grantUpdatePermission($manager, $companyA);

        $role = $this->createCompanyRole($companyA);

        $membership = $this->createMember($companyB, $member);

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($companyA, $membership),
            ['role_ids' => [$role->id]]
        )->assertNotFound();
    }

    public function test_pending_membership_roles_cannot_be_updated(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($creator);

        $this->grantUpdatePermission($manager, $company);

        $role = $this->createCompanyRole($company);

        $membership = $this->createMember(
            $company,
            $invitee,
            'pending'
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$role->id]]
        )->assertConflict();
    }

    public function test_company_owner_roles_cannot_be_modified(): void
    {
        $owner = User::factory()->create();
        $company = $this->createCompany($owner);

        $permission = Permission::create([
            'name' => 'Update Company Members',
            'slug' => 'companies.members.update',
            'module' => 'companies',
            'is_active' => true,
        ]);

        $ownerRole = $this->createCompanyRole(
            $company,
            'Company Owner',
            'company-owner'
        );

        $ownerRole->permissions()->attach($permission->id);

        $membership = $this->createMember(
            $company,
            $owner
        );

        $membership->roles()->attach($ownerRole->id, [
            'company_id' => $company->id,
        ]);

        $anotherRole = $this->createCompanyRole(
            $company,
            'Engineer',
            'engineer'
        );

        Sanctum::actingAs($owner);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$anotherRole->id]]
        )->assertForbidden();

        $this->assertDatabaseHas('company_membership_roles', [
            'company_membership_id' => $membership->id,
            'role_id' => $ownerRole->id,
        ]);
    }

    public function test_company_owner_role_cannot_be_assigned_to_another_member(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        $ownerRole = $this->createCompanyRole(
            $company,
            'Company Owner',
            'company-owner'
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$ownerRole->id]]
        )->assertForbidden();

        $this->assertDatabaseMissing('company_membership_roles', [
            'company_membership_id' => $membership->id,
            'role_id' => $ownerRole->id,
        ]);
    }

    public function test_role_from_another_company_cannot_be_assigned(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();
        $anotherCreator = User::factory()->create();

        $company = $this->createCompany($creator);

        $anotherCompany = $this->createCompany($anotherCreator);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        $foreignRole = $this->createCompanyRole($anotherCompany);

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$foreignRole->id]]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('role_ids.0');
    }

    public function test_inactive_role_cannot_be_assigned(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $this->grantUpdatePermission($manager, $company);

        $membership = $this->createMember($company, $member);

        $inactiveRole = $this->createCompanyRole(
            $company,
            'Inactive Engineer',
            'inactive-engineer',
            false
        );

        Sanctum::actingAs($manager);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$inactiveRole->id]]
        )->assertUnprocessable()
            ->assertJsonValidationErrors('role_ids.0');
    }

    public function test_unauthenticated_user_cannot_update_member_roles(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($creator);

        $membership = $this->createMember($company, $member);

        $role = $this->createCompanyRole($company);

        $this->putJson(
            $this->updateUrl($company, $membership),
            ['role_ids' => [$role->id]]
        )->assertUnauthorized();
    }
}