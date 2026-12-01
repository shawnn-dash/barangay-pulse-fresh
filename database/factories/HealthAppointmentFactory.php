<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\HealthAppointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HealthAppointment> */
class HealthAppointmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference_no' => HealthAppointment::newReference('HLT'),
            'barangay_id' => Barangay::factory(),
            'user_id' => User::factory(),
            'service_type' => 'General check-up',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'preferred_time' => 'morning',
            'concern' => 'Routine check-up.',
            'status' => 'pending',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
