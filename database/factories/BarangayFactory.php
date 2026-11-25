<?php

namespace Database\Factories;

use App\Models\Barangay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barangay>
 */
class BarangayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Barangay '.fake()->unique()->lastName(),
            'code' => 'BRG'.fake()->unique()->numerify('#####'),
            'municipality' => 'Surigao City',
            'province' => 'Surigao del Norte',
            'address' => fake()->streetAddress(),
            'contact_number' => '09171234567',
            'contact_email' => fake()->unique()->safeEmail(),
            'status' => Barangay::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => Barangay::STATUS_INACTIVE]);
    }
}
