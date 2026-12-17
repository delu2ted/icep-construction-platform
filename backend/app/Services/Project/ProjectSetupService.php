<?php

namespace App\Services\Project;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectSetupService
{
    public function createProject(
        User $user,
        Company $company,
        array $data
    ): Project {
        return DB::transaction(function () use ($user, $company, $data) {

            // 1. Find the creator's active company membership.
            $companyMembership = CompanyMembership::where(
                'company_id',
                $company->id
            )
                ->where('user_id', $user->id)
                ->where('membership_status', 'active')
                ->firstOrFail();

            // 2. Create the project.
            $project = Project::create([
                'company_id' => $company->id,
                'created_by' => $user->id,
                'name' => $data['name'],
                'code' => $data['code'],
                'description' => $data['description'] ?? null,
                'project_type' => $data['project_type'] ?? null,
                'client_name' => $data['client_name'] ?? null,
                'location' => $data['location'] ?? null,
                'country_code' => $data['country_code']
                    ?? $company->country_code,
                'currency' => $data['currency']
                    ?? $company->default_currency,
                'status' => $data['status'] ?? 'draft',
                'start_date' => $data['start_date'] ?? null,
                'expected_end_date' => $data['expected_end_date'] ?? null,
                'actual_end_date' => $data['actual_end_date'] ?? null,
            ]);

            // 3. Create the creator's active project membership.
            $projectMembership = ProjectMembership::create([
                'project_id' => $project->id,
                'company_id' => $company->id,
                'user_id' => $user->id,
                'company_membership_id' => $companyMembership->id,
                'membership_status' => 'active',
                'joined_at' => now(),
            ]);

            // 4. Define initial project administrator permissions.
            $permissions = [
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
                [
                    'name' => 'View Project',
                    'slug' => 'projects.view',
                    'module' => 'projects',
                    'description' => 'View project information.',
                ],
                [
                    'name' => 'Update Project',
                    'slug' => 'projects.update',
                    'module' => 'projects',
                    'description' => 'Update project information.',
                ],
                [
                    'name' => 'Update Project Status',
                    'slug' => 'projects.status.update',
                    'module' => 'projects',
                    'description' => 'Change project status through permitted lifecycle transitions.',
                ],
                [
                    'name' => 'Reopen Completed Project',
                    'slug' => 'projects.status.reopen',
                    'module' => 'projects',
                    'description' => 'Reopen a completed project.',
                ],
                [
                    'name' => 'Archive Project',
                    'slug' => 'projects.archive',
                    'module' => 'projects',
                    'description' => 'Archive completed or cancelled projects.',
                ],
                [
                    'name' => 'Restore Project',
                    'slug' => 'projects.restore',
                    'module' => 'projects',
                    'description' => 'Restore archived projects.',
                ],
                [
                    'name' => 'Delete Project',
                    'slug' => 'projects.delete',
                    'module' => 'projects',
                    'description' => 'Delete a project.',
                ],
                [
                    'name' => 'View Project Members',
                    'slug' => 'projects.members.view',
                    'module' => 'projects',
                    'description' => 'View project members.',
                ],
                [
                    'name' => 'Invite Project Members',
                    'slug' => 'projects.members.invite',
                    'module' => 'projects',
                    'description' => 'Invite members to a project.',
                ],
                [
                    'name' => 'Update Project Members',
                    'slug' => 'projects.members.update',
                    'module' => 'projects',
                    'description' => 'Update project member roles and status.',
                ],
                [
                    'name' => 'Remove Project Members',
                    'slug' => 'projects.members.remove',
                    'module' => 'projects',
                    'description' => 'Remove members from a project.',
                ],
                [
                    'name' => 'Suspend Project Members',
                    'slug' => 'projects.members.suspend',
                    'module' => 'projects',
                    'description' => 'Suspend active project members.',
                ],
                [
                    'name' => 'Reactivate Project Members',
                    'slug' => 'projects.members.reactivate',
                    'module' => 'projects',
                    'description' => 'Reactivate suspended project members.',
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

            // 5. Create the project administrator role.
            $adminRole = Role::create([
                'company_id' => $company->id,
                'project_id' => $project->id,
                'name' => 'Project Administrator',
                'slug' => 'project-administrator',
                'description' => 'Manages the project and its members.',
                'scope' => 'project',
                'is_system' => false,
                'is_active' => true,
            ]);

            // 6. Assign permissions to the administrator role.
            $adminRole->permissions()->sync($permissionIds);

            // 7. Assign the administrator role to the creator.
            $projectMembership->roles()->attach($adminRole->id, [
                'project_id' => $project->id,
                'company_id' => $company->id,
            ]);

            return $project->load([
                'creator',
                'memberships.user',
                'memberships.roles',
            ]);
        });
    }
}