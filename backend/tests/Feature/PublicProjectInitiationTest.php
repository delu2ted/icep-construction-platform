<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ProjectInitiation;
use App\Models\ProjectInitiationGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProjectInitiationTest extends TestCase
{
    use RefreshDatabase;

    private function createEligibleCompany(array $attributes = []): Company
    {
        return Company::factory()->create(array_merge([
            'status' => 'active',
            'accepts_client_project_requests' => true,
        ], $attributes));
    }

    private function requestData(array $overrides = []): array
    {
        return array_merge([
            'client_name' => 'John Doe',
            'client_email' => 'john@example.com',
            'client_phone' => '+250788123456',
            'project_type' => 'Residential Building',
            'project_description' => 'A two-storey residential building.',
            'location' => 'Kigali, Rwanda',
            'country_code' => 'RW',
            'company_ids' => [],
        ], $overrides);
    }

    public function test_guest_can_submit_project_request(): void
    {
        $company = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [$company->id],
            ])
        );

        $response->assertCreated()
            ->assertJsonPath(
                'message',
                'Project request submitted successfully.'
            )
            ->assertJsonCount(1, 'data.submissions');

        $this->assertDatabaseHas('project_initiation_groups', [
            'client_name' => 'John Doe',
            'submitted_by' => null,
        ]);

        $this->assertDatabaseHas('project_initiations', [
            'company_id' => $company->id,
            'status' => ProjectInitiation::STATUS_SUBMITTED,
            'submitted_by' => null,
        ]);
    }

    public function test_authenticated_client_can_submit_project_request(): void
    {
        $user = User::factory()->create();
        $company = $this->createEligibleCompany();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson(
                '/api/v1/public/project-initiations',
                $this->requestData([
                    'company_ids' => [$company->id],
                ])
            );

        $response->assertCreated();

        $this->assertDatabaseHas('project_initiation_groups', [
            'submitted_by' => $user->id,
        ]);

        $this->assertDatabaseHas('project_initiations', [
            'company_id' => $company->id,
            'submitted_by' => $user->id,
        ]);
    }

    public function test_client_can_submit_to_multiple_companies(): void
    {
        $companyA = $this->createEligibleCompany();
        $companyB = $this->createEligibleCompany();
        $companyC = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [
                    $companyA->id,
                    $companyB->id,
                    $companyC->id,
                ],
            ])
        );

        $response->assertCreated()
            ->assertJsonCount(3, 'data.submissions');

        $this->assertDatabaseCount('project_initiation_groups', 1);
        $this->assertDatabaseCount('project_initiations', 3);
    }

    public function test_each_company_receives_a_unique_reference_number(): void
    {
        $companyA = $this->createEligibleCompany();
        $companyB = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [$companyA->id, $companyB->id],
            ])
        );

        $response->assertCreated();

        $references = ProjectInitiation::query()
            ->pluck('reference_number');

        $this->assertCount(2, $references);
        $this->assertCount(2, $references->unique());
    }

    public function test_email_or_phone_is_required(): void
    {
        $company = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'client_email' => null,
                'client_phone' => null,
                'company_ids' => [$company->id],
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('client_email');

        $this->assertDatabaseCount('project_initiation_groups', 0);
    }

    public function test_email_is_not_required_when_phone_is_provided(): void
    {
        $company = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'client_email' => null,
                'client_phone' => '+250788123456',
                'company_ids' => [$company->id],
            ])
        );

        $response->assertCreated();
    }

    public function test_phone_is_not_required_when_email_is_provided(): void
    {
        $company = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'client_email' => 'john@example.com',
                'client_phone' => null,
                'company_ids' => [$company->id],
            ])
        );

        $response->assertCreated();
    }

    public function test_missing_project_information_is_rejected(): void
    {
        $company = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'client_name' => '',
                'project_type' => '',
                'company_ids' => [$company->id],
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'client_name',
                'project_type',
            ]);

        $this->assertDatabaseCount('project_initiation_groups', 0);
    }

    public function test_inactive_company_cannot_receive_request(): void
    {
        $company = $this->createEligibleCompany([
            'status' => 'inactive',
        ]);

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [$company->id],
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('company_ids');

        $this->assertDatabaseCount('project_initiation_groups', 0);
        $this->assertDatabaseCount('project_initiations', 0);
    }

    public function test_company_that_disabled_requests_cannot_receive_request(): void
    {
        $company = $this->createEligibleCompany([
            'accepts_client_project_requests' => false,
        ]);

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [$company->id],
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('company_ids');

        $this->assertDatabaseCount('project_initiation_groups', 0);
    }

    public function test_invalid_company_id_is_rejected(): void
    {
        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [
                    '00000000-0000-0000-0000-000000000000',
                ],
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('company_ids');

        $this->assertDatabaseCount('project_initiation_groups', 0);
    }

    public function test_duplicate_company_ids_are_rejected_by_request_validation(): void
    {
        $company = $this->createEligibleCompany();

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [$company->id, $company->id],
            ])
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('company_ids.1');

        $this->assertDatabaseCount('project_initiation_groups', 0);
    }

    public function test_submission_response_does_not_expose_private_company_information(): void
    {
        $company = $this->createEligibleCompany([
            'legal_name' => 'Private Legal Name Ltd',
            'registration_number' => '123456789',
            'contact_email' => 'private@example.com',
        ]);

        $response = $this->postJson(
            '/api/v1/public/project-initiations',
            $this->requestData([
                'company_ids' => [$company->id],
            ])
        );

        $response->assertCreated()
            ->assertJsonMissingPath('data.submissions.0.company.legal_name')
            ->assertJsonMissingPath('data.submissions.0.company.registration_number')
            ->assertJsonMissingPath('data.submissions.0.company.contact_email');
    }
}
