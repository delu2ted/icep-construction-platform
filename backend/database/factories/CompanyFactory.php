<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'legal_name' => $name . ' Ltd',
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(6)),
            'registration_number' => fake()->optional()->numerify('########'),
            'country_code' => 'RW',
            'default_currency' => 'RWF',
            'timezone' => 'Africa/Kigali',
            'contact_email' => fake()->companyEmail(),
            'phone' => '+250' . fake()->numerify('7########'),
            'website' => fake()->optional()->url(),
            'status' => 'active',
            'accepts_client_project_requests' => false,
            'created_by' => User::factory(),
        ];
    }
}