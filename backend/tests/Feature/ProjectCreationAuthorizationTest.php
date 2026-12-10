<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCreationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private ProjectPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = app(ProjectPolicy::class);
    }

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ABC Construction',
            'slug' => 'abc-construction-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createCompanyMembership(
        Company $company,
        User $user,
        string $status = 'active'
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => $status,
            'joined_at' => now(),
        ]);
    }

    private function assignCompanyPermission(
        Company $company,
        CompanyMembership $membership,
        string $permissionSlug
    ): void {
        $permission = Permission::create([
            'name' => 'Test Permission',
            'slug' => $permissionSlug,
            'module' => 'projects',
            'is_active' => true,
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager-' . uniqid(),
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $membership->roles()->attach($role->id, [
            'company_id' => $company->id,
        ]);
    }

    public function test_company_member_with_create_permission_can_create_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership(
            $company,
            $user
        );

        $this->assignCompanyPermission(
            $company,
            $membership,
            'projects.create'
        );

        $this->assertTrue(
            $this->policy->create($user, $company)
        );
    }

    public function test_company_member_without_create_permission_cannot_create_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $this->createCompanyMembership(
            $company,
            $user
        );

        $this->assertFalse(
            $this->policy->create($user, $company)
        );
    }

    public function test_user_cannot_create_project_in_another_company(): void
    {
        $user = User::factory()->create();

        $companyA = $this->createCompany($user);

        $companyB = $this->createCompany(
            User::factory()->create()
        );

        $membership = $this->createCompanyMembership(
            $companyA,
            $user
        );

        $this->assignCompanyPermission(
            $companyA,
            $membership,
            'projects.create'
        );

        $this->assertTrue(
            $this->policy->create($user, $companyA)
        );

        $this->assertFalse(
            $this->policy->create($user, $companyB)
        );
    }

    public function test_suspended_company_member_cannot_create_project(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);

        $membership = $this->createCompanyMembership(
            $company,
            $user,
            'suspended'
        );

        $this->assignCompanyPermission(
            $company,
            $membership,
            'projects.create'
        );

        $this->assertFalse(
            $this->policy->create($user, $company)
        );
    }
}