<?php

namespace App\Models;

use App\Models\Concerns\IsTransaction;
use Database\Factories\BlotterReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlotterReport extends Model
{
    /** @use HasFactory<BlotterReportFactory> */
    use HasFactory, IsTransaction;

    public const KIND_LABEL = 'Blotter Report';

    public const STATUSES = ['pending', 'under_review', 'scheduled', 'resolved', 'dismissed', 'cancelled'];

    public const TRANSITIONS = [
        'pending' => ['under_review', 'dismissed'],
        'under_review' => ['scheduled', 'resolved', 'dismissed'],
        'scheduled' => ['resolved', 'dismissed'],
    ];

    public const CANCELLABLE = ['pending'];

    public const REMARKS_REQUIRED = ['resolved', 'dismissed'];

    public const INCIDENT_TYPES = [
        'Theft', 'Physical injury', 'Harassment or threats', 'Property dispute',
        'Noise complaint', 'Domestic concern', 'Vandalism', 'Other',
    ];

    protected $fillable = [
        'incident_type', 'incident_date', 'incident_time', 'location', 'description',
        'respondent_name', 'respondent_address', 'witnesses',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'hearing_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    public function summary(): string
    {
        return $this->incident_type.' at '.$this->location;
    }
}
