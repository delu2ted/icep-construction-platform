<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create or retrieve the development user
        $user = User::firstOrCreate(
            ['email' => 'test@icep.local'],
            [
                'name' => 'ICEP Test User',
                'password' => Hash::make(Str::random(40)),
            ]
        );

        // 2. Create or retrieve the test company
        $company = Company::firstOrCreate(
            ['slug' => 'abc-construction'],
            [
                'name' => 'ABC Construction Ltd',
                'legal_name' => 'ABC Construction Limited',
                'country_code' => 'RW',
                'default_currency' => 'RWF',
                'timezone' => 'Africa/Kigali',
                'status' => 'active',
                'created_by' => $user->id,
            ]
        );

        // 3. Create or retrieve company membership
        $membership = CompanyMembership::updateOrCreate(
            [
                'company_id' => $company->id,
                'user_id' => $user->id,
            ],
            [
                'membership_status' => 'active',
                'joined_at' => now(),
            ]
        );

        // 4. Create or retrieve the permission
        $permission = Permission::firstOrCreate(
            ['slug' => 'projects.create'],
            [
                'name' => 'Create Project',
                'module' => 'projects',
                'description' => 'Allows a user to create construction projects.',
                'is_active' => true,
            ]
        );

        // 5. Create or retrieve the company role
        $role = Role::firstOrCreate(
            [
                'company_id' => $company->id,
                'slug' => 'project-manager',
            ],
            [
                'name' => 'Project Manager',
                'description' => 'Manages construction projects.',
                'scope' => 'company',
                'is_system' => false,
                'is_active' => true,
            ]
        );

        // 6. Assign permission to role
        $role->permissions()->syncWithoutDetaching([
            $permission->id,
        ]);

        // 7. Assign role to company membership
        $membership->roles()->syncWithoutDetaching([
            $role->id => [
                'company_id' => $company->id,
            ],
        ]);
    }
}