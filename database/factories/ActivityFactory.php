<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Activity> */
class ActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barangay_id' => Barangay::factory(),
            'created_by' => User::factory()->admin(),
            'title' => 'Community clean-up drive',
            'category' => 'Community Service',
            'participation' => 'open',
            'starts_at' => now()->addDays(5)->setTime(8, 0),
            'ends_at' => now()->addDays(5)->setTime(12, 0),
            'venue' => 'Barangay Hall',
            'description' => 'Join us in cleaning the drainage systems of our neighbourhood.',
            'capacity' => null,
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

    public function youthOnly(): static
    {
        return $this->state(fn () => ['participation' => 'youth']);
    }

    public function past(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subDays(3)->setTime(8, 0), 'ends_at' => now()->subDays(3)->setTime(12, 0)]);
    }

    public function started(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2)]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['cancelled_at' => now(), 'cancellation_reason' => 'Bad weather']);
    }
}
