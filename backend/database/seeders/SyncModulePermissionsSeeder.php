<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SyncModulePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            /*
             * 1. Define all module permissions.
             */
            $permissions = [
                // Company-level permissions
                [
                    'name' => 'Create Projects',
                    'slug' => 'projects.create',
                    'module' => 'projects',
                    'description' => 'Create projects within a company.',
                ],

                // Shared project workspace
                [
                    'name' => 'View Project',
                    'slug' => 'projects.view',
                    'module' => 'projects',
                    'description' => 'View project information.',
                ],
                [
                    'name' => 'View Documents',
                    'slug' => 'documents.view',
                    'module' => 'documents',
                    'description' => 'View project documents.',
                ],
                [
                    'name' => 'View Drawings',
                    'slug' => 'drawings.view',
                    'module' => 'drawings',
                    'description' => 'View project drawings and revisions.',
                ],
                [
                    'name' => 'View Tasks',
                    'slug' => 'tasks.view',
                    'module' => 'tasks',
                    'description' => 'View project tasks and work packages.',
                ],
                [
                    'name' => 'View Project Members',
                    'slug' => 'projects.members.view',
                    'module' => 'projects',
                    'description' => 'View project team members.',
                ],

                // Professional modules
                [
                    'name' => 'View Engineering',
                    'slug' => 'engineering.view',
                    'module' => 'engineering',
                    'description' => 'Access engineering and structural design tools.',
                ],
                [
                    'name' => 'View Quantity Surveying',
                    'slug' => 'quantity_surveying.view',
                    'module' => 'quantity_surveying',
                    'description' => 'Access quantity takeoff and material calculations.',
                ],
                [
                    'name' => 'View Scheduling',
                    'slug' => 'scheduling.view',
                    'module' => 'scheduling',
                    'description' => 'View project schedules and progress.',
                ],
                [
                    'name' => 'View Procurement',
                    'slug' => 'procurement.view',
                    'module' => 'procurement',
                    'description' => 'Access procurement and supplier management.',
                ],
                [
                    'name' => 'View Inventory',
                    'slug' => 'inventory.view',
                    'module' => 'inventory',
                    'description' => 'Access construction materials and site store.',
                ],
                [
                    'name' => 'View Site Management',
                    'slug' => 'site_management.view',
                    'module' => 'site_management',
                    'description' => 'Access daily site management and reporting.',
                ],
                [
                    'name' => 'View Finance',
                    'slug' => 'finance.view',
                    'module' => 'finance',
                    'description' => 'Access project finance and cost control.',
                ],
                [
                    'name' => 'View Health and Safety',
                    'slug' => 'safety.view',
                    'module' => 'safety',
                    'description' => 'Access construction health and safety management.',
                ],
            ];

            /*
             * 2. Create or retrieve permissions.
             */
            $permissionIds = [];

            foreach ($permissions as $permissionData) {
                $permission = Permission::firstOrCreate(
                    ['slug' => $permissionData['slug']],
                    array_merge($permissionData, [
                        'is_active' => true,
                    ])
                );

                $permissionIds[$permission->slug] = $permission->id;
            }

            /*
             * 3. Give existing Company Owners project creation access.
             */
            $companyOwnerPermissionIds = [
                $permissionIds['projects.create'],
            ];

            Role::where('scope', 'company')
                ->where('slug', 'company-owner')
                ->whereNull('project_id')
                ->chunkById(100, function ($roles) use (
                    $companyOwnerPermissionIds
                ) {
                    foreach ($roles as $role) {
                        $role->permissions()->syncWithoutDetaching(
                            $companyOwnerPermissionIds
                        );
                    }
                });

            /*
             * 4. Give existing Project Administrators
             * shared workspace and professional module access.
             */
            $projectAdminPermissionIds = collect($permissionIds)
                ->except('projects.create')
                ->values()
                ->all();

            Role::where('scope', 'project')
                ->where('slug', 'project-administrator')
                ->whereNotNull('project_id')
                ->chunkById(100, function ($roles) use (
                    $projectAdminPermissionIds
                ) {
                    foreach ($roles as $role) {
                        $role->permissions()->syncWithoutDetaching(
                            $projectAdminPermissionIds
                        );
                    }
                });
        });

        $this->command?->info(
            'Module permissions successfully synchronized.'
        );
    }
}