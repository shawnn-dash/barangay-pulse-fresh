<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceRequest> */
class ServiceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference_no' => ServiceRequest::newReference('IND'),
            'barangay_id' => Barangay::factory(),
            'user_id' => User::factory(),
            'service_type' => 'indigency',
            'purpose' => 'Medical assistance',
            'details' => null,
            'copies' => 1,
            'status' => 'pending',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
