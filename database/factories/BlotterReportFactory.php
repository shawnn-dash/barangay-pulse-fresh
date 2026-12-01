<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\BlotterReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BlotterReport> */
class BlotterReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference_no' => BlotterReport::newReference('BLT'),
            'barangay_id' => Barangay::factory(),
            'user_id' => User::factory(),
            'incident_type' => 'Noise complaint',
            'incident_date' => now()->subDay()->format('Y-m-d'),
            'incident_time' => '21:30',
            'location' => 'Purok 3 main road',
            'description' => 'Loud music played every night past midnight by a neighbour.',
            'respondent_name' => 'Neighbour Name',
            'status' => 'pending',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
