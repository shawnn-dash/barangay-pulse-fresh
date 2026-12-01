<?php

namespace App\Models;

use App\Models\Concerns\IsTransaction;
use App\Support\ServiceCatalog;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory, IsTransaction;

    public const KIND_LABEL = 'Service Request';

    public const STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'completed', 'cancelled'];

    public const TRANSITIONS = [
        'pending' => ['under_review', 'approved', 'rejected'],
        'under_review' => ['approved', 'rejected'],
        'approved' => ['completed'],
    ];

    public const CANCELLABLE = ['pending'];

    public const REMARKS_REQUIRED = ['rejected'];

    // Only what the resident types. Status, reference, owner and barangay are set by the server.
    protected $fillable = ['service_type', 'purpose', 'details', 'copies', 'household_members', 'monthly_income'];

    protected function casts(): array
    {
        return [
            'copies' => 'integer',
            'household_members' => 'integer',
            'monthly_income' => 'decimal:2',
            'handled_at' => 'datetime',
        ];
    }

    public function serviceLabel(): string
    {
        return ServiceCatalog::label($this->service_type);
    }

    public function summary(): string
    {
        return $this->serviceLabel().': '.$this->purpose;
    }
}
