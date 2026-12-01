<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barangay_id' => Barangay::factory(),
            'author_id' => User::factory()->admin(),
            'title' => 'Scheduled water interruption',
            'body' => 'Water supply will be interrupted on Saturday from 8 AM to 2 PM for pipe repairs.',
            'category' => 'Advisory',
            'audience_purok' => null,
            'is_urgent' => false,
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
}
