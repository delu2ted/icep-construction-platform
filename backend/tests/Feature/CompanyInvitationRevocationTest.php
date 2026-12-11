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

class CompanyInvitationRevocationTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function grantRemovePermission(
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
            'name' => 'Remove Company Members',
            'slug' => 'companies.members.remove',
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

    private function createInvitation(
        Company $company,
        User $invitee
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'pending',
            'invited_at' => now(),
        ]);
    }

    public function test_authorized_user_can_revoke_pending_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($owner, $company);

        $membership = $this->createInvitation($company, $invitee);

        Sanctum::actingAs($owner);

        $response = $this->deleteJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/invitation"
        );

        $response->assertOk();

        $this->assertDatabaseMissing('company_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_user_without_remove_permission_cannot_revoke_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'membership_status' => 'active',
        ]);

        $membership = $this->createInvitation($company, $invitee);

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/invitation"
        )->assertForbidden();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_active_membership_cannot_be_revoked_as_invitation(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantRemovePermission($owner, $company);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $member->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/invitation"
        )->assertConflict();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_invitation_from_another_company_cannot_be_revoked(): void
    {
        $owner = User::factory()->create();
        $anotherOwner = User::factory()->create();
        $invitee = User::factory()->create();

        $companyA = $this->createCompany($owner);

        $companyB = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $anotherOwner->id,
        ]);

        $this->grantRemovePermission($owner, $companyA);

        $membership = $this->createInvitation($companyB, $invitee);

        Sanctum::actingAs($owner);

        $this->deleteJson(
            "/api/v1/companies/{$companyA->id}/members/{$membership->id}/invitation"
        )->assertNotFound();

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_revoke_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($owner);

        $membership = $this->createInvitation($company, $invitee);

        $this->deleteJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/invitation"
        )->assertUnauthorized();
    }
}