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

class ProjectArchivingTest extends TestCase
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

    private function createProject(
        Company $company,
        User $creator,
        string $status = 'draft'
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Original Project',
            'code' => 'PRJ-001',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => $status,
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

    private function archiveUrl(
        Company $company,
        Project $project
    ): string {
        return "/api/v1/companies/{$company->id}/projects/{$project->id}/archive";
    }

    private function restoreUrl(
        Company $company,
        Project $project
    ): string {
        return "/api/v1/companies/{$company->id}/projects/{$project->id}/restore";
    }

    public function test_completed_project_can_be_archived(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertOk()
            ->assertJsonPath('message', 'Project archived successfully.')
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
            'archived_by' => $user->id,
        ]);

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_cancelled_project_can_be_archived(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'cancelled');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertOk();

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_active_project_cannot_be_archived(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'active');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_draft_project_cannot_be_archived(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'draft');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_on_hold_project_cannot_be_archived(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'on-hold');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_already_archived_project_cannot_be_archived_again(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertForbidden();
    }

    public function test_archived_project_can_be_restored(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.restore']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertOk()
            ->assertJsonPath('message', 'Project restored successfully.')
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.archived_at', null)
            ->assertJsonPath('data.archived_by', null);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
            'archived_at' => null,
            'archived_by' => null,
        ]);
    }

    public function test_restoring_project_preserves_cancelled_status(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'cancelled');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.restore']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'cancelled',
            'archived_at' => null,
        ]);
    }

    public function test_non_archived_project_cannot_be_restored(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.restore']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['project']);
    }

    public function test_user_without_archive_permission_cannot_archive_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.view']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertForbidden();

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_user_without_restore_permission_cannot_restore_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.view']
        );

        Sanctum::actingAs($user);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertForbidden();

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_unauthenticated_user_cannot_archive_project(): void
    {
        $creator = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertUnauthorized();
    }

    public function test_unauthenticated_user_cannot_restore_project(): void
    {
        $creator = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertUnauthorized();
    }

    public function test_suspended_project_member_cannot_archive_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        ProjectMembership::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->update(['membership_status' => 'suspended']);

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertForbidden();

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_suspended_company_member_cannot_archive_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.archive']
        );

        CompanyMembership::where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->update(['membership_status' => 'suspended']);

        Sanctum::actingAs($user);

        $this->patchJson($this->archiveUrl($company, $project))
            ->assertForbidden();

        $this->assertNull($project->fresh()->archived_at);
    }

    public function test_suspended_project_member_cannot_restore_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.restore']
        );

        ProjectMembership::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->update(['membership_status' => 'suspended']);

        Sanctum::actingAs($user);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertForbidden();

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_suspended_company_member_cannot_restore_project(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.restore']
        );

        CompanyMembership::where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->update(['membership_status' => 'suspended']);

        Sanctum::actingAs($user);

        $this->patchJson($this->restoreUrl($company, $project))
            ->assertForbidden();

        $this->assertNotNull($project->fresh()->archived_at);
    }

    public function test_archived_project_members_cannot_be_viewed(): void
    {
        $creator = User::factory()->create();
        $user = User::factory()->create();

        $company = $this->createCompany($creator);
        $project = $this->createProject($company, $creator, 'completed');

        $project->update([
            'archived_at' => now(),
            'archived_by' => $creator->id,
        ]);

        $this->assignProjectPermissions(
            $company,
            $project,
            $user,
            ['projects.members.view']
        );

        Sanctum::actingAs($user);

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members"
        );

        $response->assertForbidden();
    }

}