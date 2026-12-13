<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectStatusTest extends TestCase
{
    use RefreshDatabase;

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

    private function createProject(Company $company, User $creator): Project
    {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Original Project',
            'code' => 'PRJ-001',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'draft',
        ]);
    }

    private function assignProjectPermissions(
        Company $company,
        Project $project,
        User $user,
        array $permissionSlugs
    ): void {
        $companyMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $projectMembership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);

        $role = Role::create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'name' => 'Project Manager',
            'slug' => 'project-manager-' . uniqid(),
            'scope' => 'project',
            'is_system' => false,
            'is_active' => true,
        ]);

        foreach ($permissionSlugs as $slug) {
            $permission = Permission::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => ucfirst(str_replace('.', ' ', $slug)),
                    'module' => 'projects',
                    'is_active' => true,
                ]
            );

            $role->permissions()->attach($permission->id);
        }

        $projectMembership->roles()->attach($role->id, [
            'project_id' => $project->id,
            'company_id' => $company->id,
        ]);
    }

    private function statusUrl(Company $company, Project $project): string
    {
        return "/api/v1/companies/{$company->id}/projects/{$project->id}/status";
    }

    public function test_draft_project_can_be_activated(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertOk()
            ->assertJsonPath('data.previous_status', 'draft')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'active',
        ]);
    }

    public function test_active_project_can_be_put_on_hold(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);
        $project->update(['status' => 'active']);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'on-hold',
        ])->assertOk()
            ->assertJsonPath('data.status', 'on-hold');
    }

    public function test_active_project_can_be_completed_and_actual_end_date_is_recorded(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);
        $project->update(['status' => 'active']);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'completed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.actual_end_date', now()->startOfDay()->toISOString());

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
        ]);

        $this->assertNotNull($project->fresh()->actual_end_date);
    }

    public function test_completed_project_can_be_reopened_with_both_permissions(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $project->update([
            'status' => 'completed',
            'actual_end_date' => now()->toDateString(),
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            [
                'projects.status.update',
                'projects.status.reopen',
            ]
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.actual_end_date', null);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'active',
            'actual_end_date' => null,
        ]);
    }

    public function test_completed_project_cannot_be_reopened_without_reopen_permission(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $project->update(['status' => 'completed']);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
        ]);
    }

    public function test_user_without_status_permission_cannot_change_project_status(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.view']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'draft',
        ]);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'completed',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'draft',
        ]);
    }

    public function test_cancelled_project_cannot_change_status(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);
        $project->update(['status' => 'cancelled']);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_unauthenticated_user_cannot_change_project_status(): void
    {
        $creator = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertUnauthorized();
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'archived',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_suspended_project_member_cannot_change_project_status(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        ProjectMembership::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->update(['membership_status' => 'suspended']);

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'draft',
        ]);
    }

    public function test_user_with_suspended_company_membership_cannot_change_project_status(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        CompanyMembership::where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->update(['membership_status' => 'suspended']);

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'active',
        ])->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'draft',
        ]);
    }

    public function test_completing_project_preserves_existing_actual_end_date(): void
    {
        $user = User::factory()->create();

        $company = $this->createCompany($user);
        $project = $this->createProject($company, $user);

        $existingDate = '2026-11-30';

        $project->update([
            'status' => 'active',
            'actual_end_date' => $existingDate,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.status.update']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->statusUrl($company, $project), [
            'status' => 'completed',
        ])->assertOk();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
            'actual_end_date' => $existingDate,
        ]);
    }

}