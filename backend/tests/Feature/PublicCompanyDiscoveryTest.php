<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCompanyDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function createEligibleCompany(array $attributes = []): Company
    {
        return Company::factory()->create(array_merge([
            'status' => 'active',
            'accepts_client_project_requests' => true,
        ], $attributes));
    }

    public function test_guest_can_view_eligible_companies(): void
    {
        $company = $this->createEligibleCompany([
            'name' => 'Kigali Construction Ltd',
        ]);

        $response = $this->getJson('/api/v1/public/companies');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $company->id)
            ->assertJsonPath('data.0.name', 'Kigali Construction Ltd');
    }

    public function test_inactive_companies_are_excluded(): void
    {
        $this->createEligibleCompany([
            'status' => 'inactive',
        ]);

        $response = $this->getJson('/api/v1/public/companies');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_companies_that_disabled_requests_are_excluded(): void
    {
        $this->createEligibleCompany([
            'accepts_client_project_requests' => false,
        ]);

        $response = $this->getJson('/api/v1/public/companies');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_search_filters_companies_by_name(): void
    {
        $this->createEligibleCompany([
            'name' => 'Kigali Construction Ltd',
        ]);

        $this->createEligibleCompany([
            'name' => 'Rwanda Engineering Ltd',
        ]);

        $response = $this->getJson(
            '/api/v1/public/companies?search=Kigali'
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.name',
                'Kigali Construction Ltd'
            );
    }

    public function test_country_code_filter_works(): void
    {
        $this->createEligibleCompany([
            'country_code' => 'RW',
        ]);

        $this->createEligibleCompany([
            'country_code' => 'UG',
        ]);

        $response = $this->getJson(
            '/api/v1/public/companies?country_code=RW'
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.country_code', 'RW');
    }

    public function test_public_company_information_does_not_expose_private_fields(): void
    {
        $this->createEligibleCompany([
            'legal_name' => 'Private Legal Name Ltd',
            'registration_number' => '123456789',
            'contact_email' => 'private@example.com',
            'phone' => '+250788123456',
        ]);

        $response = $this->getJson('/api/v1/public/companies');

        $response->assertOk()
            ->assertJsonMissingPath('data.0.legal_name')
            ->assertJsonMissingPath('data.0.registration_number')
            ->assertJsonMissingPath('data.0.contact_email')
            ->assertJsonMissingPath('data.0.phone')
            ->assertJsonMissingPath('data.0.status')
            ->assertJsonMissingPath('data.0.accepts_client_project_requests');
    }

    public function test_results_are_paginated(): void
    {
        Company::factory()
            ->count(16)
            ->create([
                'status' => 'active',
                'accepts_client_project_requests' => true,
            ]);

        $response = $this->getJson('/api/v1/public/companies');

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_invalid_country_code_is_rejected(): void
    {
        $response = $this->getJson(
            '/api/v1/public/companies?country_code=RWA'
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('country_code');
    }
}