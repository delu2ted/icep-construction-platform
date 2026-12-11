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

class CompanyManagementTest extends TestCase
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

    private function grantCompanyPermission(
        User $user,
        Company $company,
        string $permissionSlug
    ): void {
        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $permission = Permission::create([
            'name' => 'Test Permission',
            'slug' => $permissionSlug,
            'module' => 'testing',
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

    /**
     * A user with viewing permission can retrieve company details.
     */
    public function test_user_with_view_permission_can_view_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->grantCompanyPermission(
            $user,
            $company,
            'companies.view'
        );

        Sanctum::actingAs($user);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}"
        );

        $response->assertOk()
            ->assertJsonPath('data.id', $company->id)
            ->assertJsonPath('data.name', 'ICEP Construction')
            ->assertJsonPath('data.country_code', 'RW');
    }

    /**
     * A user without viewing permission cannot view company details.
     */
    public function test_user_without_view_permission_cannot_view_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}"
        );

        $response->assertForbidden();
    }

    /**
     * A user with update permission can update company details.
     */
    public function test_user_with_update_permission_can_update_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->grantCompanyPermission(
            $user,
            $company,
            'companies.update'
        );

        Sanctum::actingAs($user);

        $response = $this->putJson(
            "/api/v1/companies/{$company->id}",
            [
                'name' => 'ICEP Engineering Ltd',
                'legal_name' => 'ICEP Engineering Limited',
                'country_code' => 'RW',
                'default_currency' => 'RWF',
                'timezone' => 'Africa/Kigali',
                'contact_email' => 'info@icep.com',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.name', 'ICEP Engineering Ltd');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'ICEP Engineering Ltd',
            'legal_name' => 'ICEP Engineering Limited',
            'contact_email' => 'info@icep.com',
        ]);
    }

    /**
     * A user without update permission cannot update company details.
     */
    public function test_user_without_update_permission_cannot_update_company(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson(
            "/api/v1/companies/{$company->id}",
            [
                'name' => 'Unauthorized Update',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'ICEP Construction',
        ]);
    }

    /**
     * A user cannot access another company's details.
     */
    public function test_user_cannot_access_another_company(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $companyA = $this->createCompany($user);

        $companyB = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'status' => 'active',
            'created_by' => $anotherUser->id,
        ]);

        $this->grantCompanyPermission(
            $user,
            $companyA,
            'companies.view'
        );

        Sanctum::actingAs($user);

        $response = $this->getJson(
            "/api/v1/companies/{$companyB->id}"
        );

        $response->assertForbidden();
    }

    /**
     * Unauthenticated users cannot view or update companies.
     */
    public function test_unauthenticated_users_cannot_manage_companies(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->getJson("/api/v1/companies/{$company->id}")
            ->assertUnauthorized();

        $this->patchJson(
            "/api/v1/companies/{$company->id}",
            ['name' => 'Unauthorized Update']
        )->assertUnauthorized();
    }

    /**
     * Partial updates modify only the supplied fields.
     */
    public function test_company_can_be_partially_updated(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->grantCompanyPermission(
            $user,
            $company,
            'companies.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}",
            [
                'phone' => '+250788000000',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.phone', '+250788000000');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'ICEP Construction',
            'phone' => '+250788000000',
            'country_code' => 'RW',
        ]);
    }

    /**
     * Slug and status cannot be changed through the update endpoint.
     */
    public function test_company_slug_and_status_cannot_be_changed(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->grantCompanyPermission(
            $user,
            $company,
            'companies.update'
        );

        Sanctum::actingAs($user);

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}",
            [
                'name' => 'Updated ICEP',
                'slug' => 'modified-slug',
                'status' => 'suspended',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Updated ICEP',
            'slug' => 'icep-construction',
            'status' => 'active',
        ]);
    }
}