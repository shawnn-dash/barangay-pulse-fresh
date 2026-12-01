<?php

namespace App\Support;

/** The barangay services a resident can request through the generic service-request form. */
class ServiceCatalog
{
    public const TYPES = [
        'indigency' => [
            'label' => 'Certificate of Indigency',
            'prefix' => 'IND',
            'icon' => '📄',
            'description' => 'Proof that your household qualifies as low-income, for assistance programs.',
            'purposes' => ['Medical assistance', 'Educational assistance', 'Financial assistance', 'Legal assistance'],
            'details_label' => 'Additional information (optional)',
            'details_required' => false,
            'copies' => true,
            'income' => true,
        ],
        'clearance' => [
            'label' => 'Barangay Clearance',
            'prefix' => 'CLR',
            'icon' => '📜',
            'description' => 'Certifies that you are a resident in good standing, for employment or other requirements.',
            'purposes' => ['Employment', 'Business', 'Travel', 'School requirement'],
            'details_label' => 'Additional information (optional)',
            'details_required' => false,
            'copies' => true,
            'income' => false,
        ],
        'business_permit' => [
            'label' => 'Business Permit',
            'prefix' => 'BPR',
            'icon' => '💼',
            'description' => 'Barangay clearance to operate a business in your barangay.',
            'purposes' => ['New permit', 'Renewal'],
            'details_label' => 'Business name, type and address',
            'details_required' => true,
            'copies' => false,
            'income' => false,
        ],
        'scholarship' => [
            'label' => 'Scholarship Program',
            'prefix' => 'SCH',
            'icon' => '🎓',
            'description' => 'Apply for the barangay scholarship program.',
            'purposes' => ['New application', 'Renewal'],
            'details_label' => 'School, course and year level',
            'details_required' => true,
            'copies' => false,
            'income' => false,
        ],
        'senior_id' => [
            'label' => 'Senior Citizen ID',
            'prefix' => 'SID',
            'icon' => '🪪',
            'description' => 'Request a Senior Citizen ID (for residents aged 60 and above).',
            'purposes' => ['New ID', 'Replacement of lost ID'],
            'details_label' => 'Birth date and other details',
            'details_required' => true,
            'copies' => false,
            'income' => false,
        ],
    ];

    public static function keys(): array
    {
        return array_keys(self::TYPES);
    }

    public static function get(?string $key): ?array
    {
        return self::TYPES[$key] ?? null;
    }

    public static function label(?string $key): string
    {
        return self::TYPES[$key]['label'] ?? 'Service Request';
    }

    public static function prefix(?string $key): string
    {
        return self::TYPES[$key]['prefix'] ?? 'SRV';
    }
}
