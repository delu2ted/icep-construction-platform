<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_belong_to_multiple_companies(): void
    {
        $user = User::factory()->create();

        $companyA = Company::create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $user->id,
        ]);

        $companyB = Company::create([
            'name' => 'Company B',
            'slug' => 'company-b',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $user->id,
        ]);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $this->assertCount(2, $user->companies);
        $this->assertCount(2, $user->companyMemberships);
    }

    public function test_company_can_have_multiple_users(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $company = Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $owner->id,
        ]);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'membership_status' => 'active',
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $member->id,
            'membership_status' => 'active',
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $this->assertCount(2, $company->users);
        $this->assertCount(2, $company->memberships);
    }

    public function test_membership_role_and_status_are_stored_correctly(): void
    {
        $user = User::factory()->create();

        $company = Company::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $user->id,
        ]);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'role' => 'admin',
            'joined_at' => now(),
        ]);

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
            'role' => 'admin',
            'membership_status' => 'active',
        ]);
    }

    public function test_duplicate_company_membership_is_prevented(): void
    {
        $user = User::factory()->create();

        $company = Company::create([
            'name' => 'Duplicate Test Company',
            'slug' => 'duplicate-test-company',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $user->id,
        ]);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'role' => 'member',
        ]);
    }
}