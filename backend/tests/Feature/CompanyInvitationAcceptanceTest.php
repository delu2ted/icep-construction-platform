<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyInvitationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(User $user): Company
    {
        return Company::create([
            'name' => 'ICEP Construction',
            'slug' => 'icep-construction',
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function createPendingInvitation(
        Company $company,
        User $invitee,
        User $inviter
    ): CompanyMembership {
        return CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'pending',
            'invited_by' => $inviter->id,
            'invited_at' => now(),
        ]);
    }

    public function test_invited_user_can_accept_their_invitation(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);

        $membership = $this->createPendingInvitation(
            $company,
            $invitee,
            $inviter
        );

        Sanctum::actingAs($invitee);

        $response = $this->postJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/accept"
        );

        $response->assertOk()
            ->assertJsonPath('data.membership_status', 'active');

        $this->assertDatabaseHas('company_memberships', [
            'id' => $membership->id,
            'membership_status' => 'active',
        ]);

        $this->assertNotNull($membership->fresh()->joined_at);
    }

    public function test_user_cannot_accept_another_users_invitation(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();
        $anotherUser = User::factory()->create();

        $company = $this->createCompany($inviter);

        $membership = $this->createPendingInvitation(
            $company,
            $invitee,
            $inviter
        );

        Sanctum::actingAs($anotherUser);

        $this->postJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/accept"
        )->assertForbidden();
    }

    public function test_user_cannot_accept_an_invitation_from_another_company(): void
    {
        $inviter = User::factory()->create();
        $anotherOwner = User::factory()->create();
        $invitee = User::factory()->create();

        $companyA = $this->createCompany($inviter);

        $companyB = Company::create([
            'name' => 'Another Company',
            'slug' => 'another-company',
            'country_code' => 'UG',
            'default_currency' => 'UGX',
            'created_by' => $anotherOwner->id,
        ]);

        $membership = $this->createPendingInvitation(
            $companyB,
            $invitee,
            $anotherOwner
        );

        Sanctum::actingAs($invitee);

        $this->postJson(
            "/api/v1/companies/{$companyA->id}/members/{$membership->id}/accept"
        )->assertNotFound();
    }

    public function test_user_cannot_accept_an_already_active_membership(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $invitee->id,
            'membership_status' => 'active',
            'invited_by' => $inviter->id,
            'invited_at' => now(),
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($invitee);

        $this->postJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/accept"
        )->assertConflict();
    }

    public function test_unauthenticated_user_cannot_accept_an_invitation(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();

        $company = $this->createCompany($inviter);

        $membership = $this->createPendingInvitation(
            $company,
            $invitee,
            $inviter
        );

        $this->postJson(
            "/api/v1/companies/{$company->id}/members/{$membership->id}/accept"
        )->assertUnauthorized();
    }
}