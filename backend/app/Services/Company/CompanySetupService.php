<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\IdempotencyKey;

class CompanySetupService
{
    /**
     * Create a company and assign its creator as the first owner.
     */
    public function createCompany(User $user, array $data): Company
    {
        return DB::transaction(function () use ($user, $data) {

            // 1. Generate a unique company slug.
            $baseSlug = Str::slug($data['slug'] ?? $data['name']);
            $slug = $baseSlug;

            while (Company::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . Str::lower(Str::random(5));
            }

            // 2. Create the company.
            $company = Company::create([
                'name' => $data['name'],
                'legal_name' => $data['legal_name'] ?? null,
                'slug' => $slug,
                'registration_number' => $data['registration_number'] ?? null,
                'country_code' => $data['country_code'],
                'default_currency' => $data['default_currency'] ?? 'RWF',
                'timezone' => $data['timezone'] ?? 'Africa/Kigali',
                'contact_email' => $data['contact_email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'website' => $data['website'] ?? null,
                'status' => 'active',
                'created_by' => $user->id,
            ]);

            // 3. Create the creator's active membership.
            $membership = CompanyMembership::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'membership_status' => 'active',
                'joined_at' => now(),
            ]);

            // 4. Define initial company-owner permissions.
            $permissions = [
                [
                    'name' => 'Create Projects',
                    'slug' => 'projects.create',
                    'module' => 'projects',
                    'description' => 'Create projects within the company.',
                ],
                [
                    'name' => 'View Company',
                    'slug' => 'companies.view',
                    'module' => 'companies',
                    'description' => 'View company information.',
                ],
                [
                    'name' => 'Update Company',
                    'slug' => 'companies.update',
                    'module' => 'companies',
                    'description' => 'Update company information.',
                ],
                [
                    'name' => 'Delete Company',
                    'slug' => 'companies.delete',
                    'module' => 'companies',
                    'description' => 'Request company deletion.',
                ],
                [
                    'name' => 'Restore Company',
                    'slug' => 'companies.restore',
                    'module' => 'companies',
                    'description' => 'Restore a deleted company.',
                ],
                [
                    'name' => 'Permanently Delete Company',
                    'slug' => 'companies.force-delete',
                    'module' => 'companies',
                    'description' => 'Permanently delete a company.',
                ],
                [
                    'name' => 'View Company Members',
                    'slug' => 'companies.members.view',
                    'module' => 'companies',
                    'description' => 'View company members.',
                ],
                [
                    'name' => 'Invite Company Members',
                    'slug' => 'companies.members.invite',
                    'module' => 'companies',
                    'description' => 'Invite members to the company.',
                ],
                [
                    'name' => 'Update Company Members',
                    'slug' => 'companies.members.update',
                    'module' => 'companies',
                    'description' => 'Update company membership details and roles.',
                ],
                [
                    'name' => 'Remove Company Members',
                    'slug' => 'companies.members.remove',
                    'module' => 'companies',
                    'description' => 'Remove members from the company.',
                ],
            ];

            $permissionIds = [];

            foreach ($permissions as $permissionData) {
                $permission = Permission::firstOrCreate(
                    ['slug' => $permissionData['slug']],
                    $permissionData
                );

                $permissionIds[] = $permission->id;
            }

            // 5. Create the company-owner role.
            $ownerRole = Role::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'slug' => 'company-owner',
                ],
                [
                    'name' => 'Company Owner',
                    'description' => 'Manages the company and its administration.',
                    'scope' => 'company',
                    'is_system' => false,
                    'is_active' => true,
                ]
            );

            // 6. Assign permissions to the owner role.
            $ownerRole->permissions()->sync($permissionIds);

            // 7. Assign the owner role to the creator.
            $membership->roles()->attach($ownerRole->id, [
                'company_id' => $company->id,
            ]);

            return $company;
        });
    }
}