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

class CompanyInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function grantInvitationPermission(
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
            'name' => 'Invite Company Members',
            'slug' => 'companies.members.invite',
            'module' => 'companies',
            'is_active' => true,
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Company Manager',
            'slug' => 'company-manager',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);
    }

    private function createCompanyRole(Company $company): Role
    {
        return Role::create([
            'company_id' => $company->id,
            'name' => 'Engineer',
            'slug' => 'engineer',
            'description' => 'Company engineer.',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    public function test_authorized_user_can_invite_existing_user(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantInvitationPermission($owner, $company);

        $role = $this->createCompanyRole($company);

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/members",
            [
                'email' => $invitee->email,
                'role_id' => $role->id,
            ]
        );

        $response->assertCreated()
            ->assertJsonPath(
                'data.membership_status',
                'pending'
            );

        $this->assertDatabaseHas('company_memberships', [
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'pending',
            'invited_by' => $owner->id,
        ]);

        $membership = CompanyMembership::where(
            'company_id',
            $company->id
        )->where('user_id', $invitee->id)->firstOrFail();

        $this->assertNotNull($membership->invited_at);

        $this->assertDatabaseHas('company_membership_roles', [
            'company_membership_id' => $membership->id,
            'role_id' => $role->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_user_without_invitation_permission_cannot_invite(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'membership_status' => 'active',
        ]);

        $role = $this->createCompanyRole($company);

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/members",
            [
                'email' => $invitee->email,
                'role_id' => $role->id,
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('company_memberships', [
            'company_id' => $company->id,
            'user_id' => $invitee->id,
        ]);
    }

    public function test_invitation_requires_an_existing_user(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantInvitationPermission($owner, $company);

        $role = $this->createCompanyRole($company);

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/members",
            [
                'email' => 'unknown@example.com',
                'role_id' => $role->id,
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_role_from_another_company_cannot_be_assigned(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $anotherOwner = User::factory()->create();

        $anotherCompany = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $anotherOwner->id,
        ]);

        $this->grantInvitationPermission($owner, $company);

        $foreignRole = $this->createCompanyRole($anotherCompany);

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/members",
            [
                'email' => $invitee->email,
                'role_id' => $foreignRole->id,
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('role_id');

        $this->assertDatabaseMissing('company_memberships', [
            'company_id' => $company->id,
            'user_id' => $invitee->id,
        ]);
    }

    public function test_duplicate_membership_cannot_be_invited(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantInvitationPermission($owner, $company);

        $role = $this->createCompanyRole($company);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/members",
            [
                'email' => $invitee->email,
                'role_id' => $role->id,
            ]
        );

        $response->assertStatus(409);
    }

    public function test_unauthenticated_user_cannot_invite_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->postJson(
            "/api/v1/companies/{$company->id}/members",
            [
                'email' => 'member@example.com',
                'role_id' => '00000000-0000-0000-0000-000000000000',
            ]
        )->assertUnauthorized();
    }
}