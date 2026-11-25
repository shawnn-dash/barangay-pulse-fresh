<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Factories are test-only; they set privileged columns explicitly.
            'role' => User::ROLE_RESIDENT,
            'is_approved' => true,
            'is_active' => true,
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'barangay_id' => Barangay::factory(),
            'verification_status' => User::VERIFICATION_VERIFIED,
            'must_change_password' => false,
        ];
    }

    /** Barangay Admin (belongs to a barangay). */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);
    }

    /** Platform owner: not tied to any barangay. */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_SUPER_ADMIN,
            'is_approved' => true,
            'barangay_id' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['verification_status' => User::VERIFICATION_PENDING]);
    }

    public function needsCorrection(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => User::VERIFICATION_NEEDS_CORRECTION,
            'verification_note' => 'Please fix your address.',
        ]);
    }

    public function youth(): static
    {
        return $this->state(fn (array $attributes) => ['role' => User::ROLE_YOUTH]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function unapproved(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
