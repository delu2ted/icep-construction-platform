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

class CompanyCreationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * An authenticated user can create a company.
     */
    public function test_authenticated_user_can_create_company(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/companies', [
            'name' => 'ICEP Construction Ltd',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'contact_email' => 'info@icep.com',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('companies', [
            'name' => 'ICEP Construction Ltd',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $user->id,
        ]);
    }

    /**
     * The company creator automatically becomes an active member.
     */
    public function test_company_creator_automatically_becomes_active_member(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/companies', [
            'name' => 'ICEP Technologies',
            'country_code' => 'RW',
        ])->assertCreated();

        $company = Company::where('name', 'ICEP Technologies')->firstOrFail();

        $this->assertDatabaseHas('company_memberships', [
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
        ]);
    }

    /**
     * The company creator automatically receives the Company Owner role.
     */
    public function test_company_creator_receives_company_owner_role(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/companies', [
            'name' => 'ICEP Solutions',
            'country_code' => 'RW',
        ])->assertCreated();

        $company = Company::where('name', 'ICEP Solutions')->firstOrFail();

        $membership = CompanyMembership::where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->assertTrue(
            $membership->roles()->where('slug', 'company-owner')->exists()
        );
    }

    /**
     * The Company Owner role receives all required company permissions.
     */
    public function test_company_owner_role_receives_required_permissions(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/companies', [
            'name' => 'ICEP Engineering',
            'country_code' => 'RW',
        ])->assertCreated();

        $company = Company::where('name', 'ICEP Engineering')->firstOrFail();

        $ownerRole = Role::where('company_id', $company->id)
            ->where('slug', 'company-owner')
            ->firstOrFail();

        $expectedPermissions = [
            'companies.view',
            'companies.update',
            'companies.delete',
            'companies.restore',
            'companies.force-delete',
            'companies.members.view',
            'companies.members.invite',
            'companies.members.update',
            'companies.members.remove',
        ];

        $actualPermissions = $ownerRole->permissions()
            ->pluck('slug')
            ->all();

        foreach ($expectedPermissions as $permission) {
            $this->assertContains($permission, $actualPermissions);
        }
    }

    /**
     * Unauthenticated users cannot create companies.
     */
    public function test_unauthenticated_user_cannot_create_company(): void
    {
        $response = $this->postJson('/api/v1/companies', [
            'name' => 'Unauthorized Company',
            'country_code' => 'RW',
        ]);

        $response->assertUnauthorized();

        $this->assertDatabaseMissing('companies', [
            'name' => 'Unauthorized Company',
        ]);
    }

    /**
     * Company creation rejects invalid information.
     */
    public function test_company_creation_rejects_invalid_data(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/companies', [
            'name' => '',
            'country_code' => 'RWA',
        ]);

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'name',
            'country_code',
        ]);
    }

    /**
     * Duplicate company slugs are handled automatically.
     */
    public function test_duplicate_company_slugs_are_handled(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = [
            'name' => 'ICEP Consulting',
            'slug' => 'icep-consulting',
            'country_code' => 'RW',
        ];

        $this->postJson('/api/v1/companies', $payload)
            ->assertCreated();

        $this->postJson('/api/v1/companies', $payload)
            ->assertCreated();

        $companies = Company::where('name', 'ICEP Consulting')->get();

        $this->assertCount(2, $companies);

        $this->assertNotEquals(
            $companies[0]->slug,
            $companies[1]->slug
        );
    }
}