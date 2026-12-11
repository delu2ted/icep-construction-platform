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

class CompanyMemberListingTest extends TestCase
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

    private function grantViewPermission(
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
            'name' => 'View Company Members',
            'slug' => 'companies.members.view',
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

    private function createMember(
        Company $company,
        string $name,
        string $email,
        string $status = 'active'
    ): CompanyMembership {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
        ]);

        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => $status,
            'invited_at' => $status === 'pending' ? now() : null,
            'joined_at' => $status === 'active' ? now() : null,
        ]);
    }

    public function test_authorized_user_can_list_company_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantViewPermission($owner, $company);

        $this->createMember(
            $company,
            'John Engineer',
            'john@example.com'
        );

        $this->createMember(
            $company,
            'Mary Architect',
            'mary@example.com',
            'pending'
        );

        $this->createMember(
            $company,
            'Peter Surveyor',
            'peter@example.com',
            'suspended'
        );

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/members"
        );

        $response->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonFragment([
                'name' => 'John Engineer',
                'email' => 'john@example.com',
            ])
            ->assertJsonFragment([
                'name' => 'Mary Architect',
                'email' => 'mary@example.com',
            ])
            ->assertJsonFragment([
                'name' => 'Peter Surveyor',
                'email' => 'peter@example.com',
            ]);
    }

    public function test_members_can_be_filtered_by_status(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantViewPermission($owner, $company);

        $this->createMember(
            $company,
            'Active Engineer',
            'active@example.com',
            'active'
        );

        $this->createMember(
            $company,
            'Pending Engineer',
            'pending@example.com',
            'pending'
        );

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/members?status=pending"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Pending Engineer',
            ])
            ->assertJsonMissing([
                'name' => 'Active Engineer',
            ]);
    }

    public function test_members_can_be_searched_by_name_or_email(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->grantViewPermission($owner, $company);

        $this->createMember(
            $company,
            'John Engineer',
            'john@example.com'
        );

        $this->createMember(
            $company,
            'Mary Architect',
            'mary@example.com'
        );

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/members?search=john"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'John Engineer',
            ]);
    }

    public function test_user_without_view_permission_cannot_list_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'membership_status' => 'active',
        ]);

        Sanctum::actingAs($owner);

        $this->getJson(
            "/api/v1/companies/{$company->id}/members"
        )->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_list_company_members(): void
    {
        $owner = User::factory()->create();

        $company = $this->createCompany($owner);

        $this->getJson(
            "/api/v1/companies/{$company->id}/members"
        )->assertUnauthorized();
    }

    public function test_members_from_another_company_are_not_returned(): void
    {
        $owner = User::factory()->create();
        $anotherOwner = User::factory()->create();

        $companyA = $this->createCompany($owner);

        $companyB = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $anotherOwner->id,
        ]);

        $this->grantViewPermission($owner, $companyA);

        $this->createMember(
            $companyB,
            'External Engineer',
            'external@example.com'
        );

        Sanctum::actingAs($owner);

        $response = $this->getJson(
            "/api/v1/companies/{$companyA->id}/members"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing([
                'name' => 'External Engineer',
            ]);
    }
}