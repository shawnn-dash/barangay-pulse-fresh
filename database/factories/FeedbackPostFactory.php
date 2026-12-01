<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\FeedbackPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeedbackPost> */
class FeedbackPostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barangay_id' => Barangay::factory(),
            'user_id' => User::factory(),
            'type' => 'feedback',
            'message' => 'Thank you for the quick response to our street light concern.',
            'rating' => 5,
            'is_anonymous' => false,
            'status' => null,
            'is_hidden' => false,
        ];
    }

    public function concern(): static
    {
        return $this->state(fn () => ['type' => 'concern', 'rating' => null, 'status' => 'open']);
    }

    public function anonymous(): static
    {
        return $this->state(fn () => ['is_anonymous' => true]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_hidden' => true, 'hidden_reason' => 'Breaks the wall rules']);
    }
}
