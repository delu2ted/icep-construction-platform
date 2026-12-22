```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ProjectInitiation;
use App\Models\ProjectInitiationGroup;
use App\Models\User;
use App\Services\ProjectInitiation\ProjectInitiationSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProjectInitiationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private ProjectInitiationSubmissionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ProjectInitiationSubmissionService::class);
    }

    private function createEligibleCompany(): Company
    {
        return Company::factory()->create([
            'status' => 'active',
            'accepts_client_project_requests' => true,
        ]);
    }

    private function requestData(): array
    {
        return [
            'client_name' => 'John Doe',
            'client_email' => 'john@example.com',
            'client_phone' => '+250788123456',
            'project_type' => 'Residential Building',
            'project_description' => 'A two-storey residential building.',
            'location' => 'Kigali, Rwanda',
            'country_code' => 'RW',
        ];
    }

    public function test_authenticated_client_can_submit_to_one_company(): void
    {
        $user = User::factory()->create();
        $company = $this->createEligibleCompany();

        $group = $this->service->submit(
            $user,
            $this->requestData(),
            [$company->id]
        );

        $this->assertInstanceOf(ProjectInitiationGroup::class, $group);
        $this->assertEquals($user->id, $group->submitted_by);
        $this->assertCount(1, $group->initiations);

        $initiation = $group->initiations->first();

        $this->assertEquals($company->id, $initiation->company_id);
        $this->assertEquals(
            ProjectInitiation::STATUS_SUBMITTED,
            $initiation->status
        );
        $this->assertNotEmpty($initiation->reference_number);
    }

    public function test_client_can_submit_to_multiple_companies(): void
    {
        $user = User::factory()->create();

        $companyA = $this->createEligibleCompany();
        $companyB = $this->createEligibleCompany();
        $companyC = $this->createEligibleCompany();

        $group = $this->service->submit(
            $user,
            $this->requestData(),
            [
                $companyA->id,
                $companyB->id,
                $companyC->id,
            ]
        );

        $this->assertCount(3, $group->initiations);

        $this->assertEquals(
            3,
            $group->initiations->pluck('company_id')->unique()->count()
        );

        $this->assertEquals(
            3,
            $group->initiations->pluck('reference_number')->unique()->count()
        );
    }

    public function test_inactive_company_is_rejected(): void
    {
        $user = User::factory()->create();

        $company = Company::factory()->create([
            'status' => 'inactive',
            'accepts_client_project_requests' => true,
        ]);

        $this->expectException(ValidationException::class);

        $this->service->submit(
            $user,
            $this->requestData(),
            [$company->id]
        );
    }

    public function test_company_that_disabled_client_requests_is_rejected(): void
    {
        $user = User::factory()->create();

        $company = Company::factory()->create([
            'status' => 'active',
            'accepts_client_project_requests' => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->service->submit(
            $user,
            $this->requestData(),
            [$company->id]
        );
    }

    public function test_guest_can_submit_project_request(): void
    {
        $company = $this->createEligibleCompany();

        $group = $this->service->submit(
            null,
            $this->requestData(),
            [$company->id]
        );

        $this->assertNull($group->submitted_by);
        $this->assertCount(1, $group->initiations);
        $this->assertNull(
            $group->initiations->first()->submitted_by
        );
    }

    public function test_submission_requires_at_least_one_company(): void
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->submit(
            $user,
            $this->requestData(),
            []
        );
    }

    public function test_invalid_company_id_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->submit(
            $user,
            $this->requestData(),
            ['00000000-0000-0000-0000-000000000000']
        );
    }

    public function test_duplicate_company_ids_create_only_one_submission(): void
    {
        $user = User::factory()->create();
        $company = $this->createEligibleCompany();

        $group = $this->service->submit(
            $user,
            $this->requestData(),
            [
                $company->id,
                $company->id,
            ]
        );

        $this->assertCount(1, $group->initiations);
    }
}
