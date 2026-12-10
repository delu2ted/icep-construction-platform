<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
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
            'joined_at' => now(),
        ]);

        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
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
            'joined_at' => now(),
        ]);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $member->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $this->assertCount(2, $company->users);
        $this->assertCount(2, $company->memberships);
    }

    public function test_membership_can_have_multiple_roles(): void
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
            'joined_at' => now(),
        ]);

        $administrator = Role::create([
            'company_id' => $company->id,
            'name' => 'Administrator',
            'slug' => 'administrator',
            'description' => 'Company administrator.',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $projectManager = Role::create([
            'company_id' => $company->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager',
            'description' => 'Manages company projects.',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $membership->roles()->attach([
            $administrator->id => ['company_id' => $company->id],
            $projectManager->id => ['company_id' => $company->id],
        ]);

        $this->assertCount(2, $membership->fresh()->roles);
    }

    public function test_duplicate_role_assignment_is_prevented(): void
    {
        $user = User::factory()->create();

        $company = Company::create([
            'name' => 'Duplicate Role Company',
            'slug' => 'duplicate-role-company',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $user->id,
        ]);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Administrator',
            'slug' => 'administrator',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);

        $this->expectException(QueryException::class);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);
    }

    public function test_role_from_another_company_cannot_be_assigned(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $companyA = Company::create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'created_by' => $userA->id,
        ]);

        $companyB = Company::create([
            'name' => 'Company B',
            'slug' => 'company-b',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $userB->id,
        ]);

        $membershipA = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $userA->id,
            'membership_status' => 'active',
        ]);

        $roleB = Role::create([
            'company_id' => $companyB->id,
            'name' => 'Company B Administrator',
            'slug' => 'company-b-administrator',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $this->expectException(QueryException::class);

        $membershipA->roles()->attach($roleB->id, [
            'company_id' => $companyA->id,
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
            'joined_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
        ]);
    }
}