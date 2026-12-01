<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CommunityReport> */
class CommunityReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference_no' => CommunityReport::newReference('RPT'),
            'barangay_id' => Barangay::factory(),
            'user_id' => User::factory(),
            'category' => 'Streetlight or electricity',
            'title' => 'Broken streetlight near the chapel',
            'description' => 'The streetlight has been out for two weeks and the road is dark at night.',
            'location' => 'Beside the chapel, Purok 2',
            'status' => 'pending',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
