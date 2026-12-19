<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyCreationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Send a company creation request with a unique idempotency key.
     */
    private function postCompany(array $payload, ?string $key = null)
    {
        return $this->postJson('/api/v1/companies', $payload, [
            'Idempotency-Key' => $key ?? (string) Str::uuid(),
        ]);
    }

    public function test_authenticated_user_can_create_company(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postCompany([
            'name' => 'ICEP Construction Ltd',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'contact_email' => 'info@icep.com',
        ])->assertCreated();

        $this->assertDatabaseHas('companies', [
            'name' => 'ICEP Construction Ltd',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $user->id,
        ]);
    }

    public function test_company_creator_automatically_becomes_active_member(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postCompany([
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

    public function test_company_creator_receives_company_owner_role(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postCompany([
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

    public function test_company_owner_role_receives_required_permissions(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postCompany([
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

    public function test_company_creation_rejects_invalid_data(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postCompany([
            'name' => '',
            'country_code' => 'RWA',
        ]);

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'name',
            'country_code',
        ]);
    }

    public function test_duplicate_company_slugs_are_handled(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = [
            'name' => 'ICEP Consulting',
            'slug' => 'icep-consulting',
            'country_code' => 'RW',
        ];

        $this->postCompany($payload)->assertCreated();

        $this->postCompany($payload)->assertCreated();

        $companies = Company::where('name', 'ICEP Consulting')->get();

        $this->assertCount(2, $companies);

        $this->assertNotEquals(
            $companies[0]->slug,
            $companies[1]->slug
        );
    }

    /**
     * Repeated requests with the same key and data create only one company.
     */
    public function test_repeated_company_creation_request_does_not_create_duplicates(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = [
            'name' => 'ICEP Idempotency Test',
            'country_code' => 'RW',
        ];

        $key = (string) Str::uuid();

        $firstResponse = $this->postCompany($payload, $key);
        $firstResponse->assertCreated();

        $companyId = $firstResponse->json('data.id');

        $secondResponse = $this->postCompany($payload, $key);
        $secondResponse->assertCreated();

        $this->assertSame($companyId, $secondResponse->json('data.id'));

        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseCount('company_memberships', 1);
    }

    /**
     * Reusing an idempotency key with different data is rejected.
     */
    public function test_idempotency_key_cannot_be_reused_with_different_data(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $key = (string) Str::uuid();

        $this->postCompany([
            'name' => 'ICEP Original Company',
            'country_code' => 'RW',
        ], $key)->assertCreated();

        $response = $this->postCompany([
            'name' => 'ICEP Different Company',
            'country_code' => 'UG',
        ], $key);

        $response->assertStatus(409);

        $this->assertDatabaseCount('companies', 1);

        $this->assertDatabaseMissing('companies', [
            'name' => 'ICEP Different Company',
        ]);
    }

    /**
     * Authenticated company creation requires an idempotency key.
     */
    public function test_company_creation_requires_idempotency_key(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/companies', [
            'name' => 'ICEP Missing Key',
            'country_code' => 'RW',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['key']);

        $this->assertDatabaseCount('companies', 0);
    }
}