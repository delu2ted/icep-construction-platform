<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_can_be_assigned_to_a_role(): void
    {
        $company = Company::create([
            'name' => 'ABC Construction Ltd',
            'slug' => 'abc-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $permission = Permission::create([
            'name' => 'Create Project',
            'slug' => 'projects.create',
            'module' => 'projects',
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $this->assertTrue(
            $role->permissions->contains('id', $permission->id)
        );

        $this->assertTrue(
            $permission->roles->contains('id', $role->id)
        );
    }

    public function test_duplicate_role_permission_assignment_is_prevented(): void
    {
        $company = Company::create([
            'name' => 'ABC Construction Ltd',
            'slug' => 'abc-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'status' => 'active',
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager',
            'scope' => 'company',
            'is_system' => false,
            'is_active' => true,
        ]);

        $permission = Permission::create([
            'name' => 'Create Project',
            'slug' => 'projects.create',
            'module' => 'projects',
            'is_active' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $role->permissions()->syncWithoutDetaching([
            $permission->id,
        ]);

        $this->assertDatabaseCount('role_permissions', 1);
    }
}