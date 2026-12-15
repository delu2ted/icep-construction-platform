<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectMemberInvitationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction-' . uniqid(),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createProject(
        Company $company,
        User $creator
    ): Project {
        return Project::create([
            'company_id' => $company->id,
            'created_by' => $creator->id,
            'name' => 'Kigali Office Construction',
            'code' => 'PRJ-' . uniqid(),
            'project_type' => 'Commercial',
            'country_code' => 'RW',
            'currency' => 'RWF',
            'status' => 'active',
        ]);
    }

    private function createCompanyMembership(
        Company $company,
        User $user
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function createPendingInvitation(
        Project $project,
        Company $company,
        User $invitee,
        User $inviter
    ): ProjectMembership {
        $companyMembership = CompanyMembership::where(
            'company_id',
            $company->id
        )
            ->where('user_id', $invitee->id)
            ->first();

        if (! $companyMembership) {
            $companyMembership = $this->createCompanyMembership(
                $company,
                $invitee
            );
        }

        return ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'pending',
            'invited_by' => $inviter->id,
            'invited_at' => now(),
        ]);
    }

    public function test_invited_user_can_accept_their_project_invitation(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);
        $project = $this->createProject($company, $inviter);

        $this->createCompanyMembership($company, $inviter);

        $membership = $this->createPendingInvitation(
            $project,
            $company,
            $invitee,
            $inviter
        );

        Sanctum::actingAs($invitee);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/accept"
        );

        $response->assertOk()
            ->assertJsonPath('data.membership_status', 'active')
            ->assertJsonPath('data.id', $membership->id);

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);

        $this->assertNotNull($membership->fresh()->joined_at);
    }

    public function test_user_cannot_accept_another_users_project_invitation(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();
        $anotherUser = User::factory()->create();

        $company = $this->createCompany($inviter);
        $project = $this->createProject($company, $inviter);

        $this->createCompanyMembership($company, $anotherUser);

        $membership = $this->createPendingInvitation(
            $project,
            $company,
            $invitee,
            $inviter
        );

        Sanctum::actingAs($anotherUser);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/accept"
        )->assertForbidden();
    }

    public function test_user_cannot_accept_invitation_through_another_project(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);

        $projectA = $this->createProject($company, $inviter);
        $projectB = $this->createProject($company, $inviter);

        $membership = $this->createPendingInvitation(
            $projectB,
            $company,
            $invitee,
            $inviter
        );

        Sanctum::actingAs($invitee);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$projectA->id}/members/{$membership->id}/accept"
        )->assertNotFound();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'pending',
        ]);
    }

    public function test_user_cannot_accept_an_already_active_project_membership(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);
        $project = $this->createProject($company, $inviter);

        $companyMembership = $this->createCompanyMembership(
            $company,
            $invitee
        );

        $membership = ProjectMembership::create([
            'project_id' => $project->id,
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'company_membership_id' => $companyMembership->id,
            'membership_status' => 'active',
            'invited_by' => $inviter->id,
            'invited_at' => now(),
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($invitee);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/accept"
        )->assertConflict();
    }

    public function test_user_cannot_accept_invitation_for_an_archived_project(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);
        $project = $this->createProject($company, $inviter);

        $membership = $this->createPendingInvitation(
            $project,
            $company,
            $invitee,
            $inviter
        );

        $project->update([
            'status' => 'completed',
            'archived_at' => now(),
            'archived_by' => $inviter->id,
        ]);

        Sanctum::actingAs($invitee);

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/accept"
        )->assertForbidden();

        $this->assertDatabaseHas('project_memberships', [
            'id' => $membership->id,
            'membership_status' => 'pending',
        ]);
    }

    public function test_unauthenticated_user_cannot_accept_project_invitation(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);
        $project = $this->createProject($company, $inviter);

        $membership = $this->createPendingInvitation(
            $project,
            $company,
            $invitee,
            $inviter
        );

        $this->postJson(
            "/api/v1/companies/{$company->id}/projects/{$project->id}/members/{$membership->id}/accept"
        )->assertUnauthorized();
    }
}