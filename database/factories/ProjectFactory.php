<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barangay_id' => Barangay::factory(),
            'created_by' => User::factory()->admin(),
            'title' => 'Covered court roofing',
            'description' => 'Installation of a new roof for the barangay covered court.',
            'location' => 'Purok 3',
            'category' => 'Building',
            'budget' => 250000,
            'start_date' => now()->subDays(10)->format('Y-m-d'),
            'target_date' => now()->addDays(40)->format('Y-m-d'),
            'phase' => 'ongoing',
            'progress' => 40,
            'status' => 'published',
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => 'draft', 'published_at' => null]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => 'archived']);
    }

    public function phase(string $phase, int $progress): static
    {
        return $this->state(fn () => ['phase' => $phase, 'progress' => $progress]);
    }
}
