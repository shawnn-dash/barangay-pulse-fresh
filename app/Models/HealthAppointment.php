<?php

namespace App\Models;

use App\Models\Concerns\IsTransaction;
use Database\Factories\HealthAppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HealthAppointment extends Model
{
    /** @use HasFactory<HealthAppointmentFactory> */
    use HasFactory, IsTransaction;

    public const KIND_LABEL = 'Health Appointment';

    public const STATUSES = ['pending', 'approved', 'rescheduled', 'rejected', 'completed', 'cancelled'];

    public const TRANSITIONS = [
        'pending' => ['approved', 'rescheduled', 'rejected'],
        'approved' => ['completed', 'rescheduled'],
        'rescheduled' => ['completed', 'rescheduled'],
    ];

    public const CANCELLABLE = ['pending', 'approved', 'rescheduled'];

    public const REMARKS_REQUIRED = ['rejected'];

    public const SERVICES = [
        'General check-up', 'Prenatal check-up', 'Child immunization', 'Blood pressure monitoring',
        'Dental check-up', 'Family planning', 'Other',
    ];

    public const TIMES = [
        'morning' => 'Morning (8:00 AM to 12:00 PM)',
        'afternoon' => 'Afternoon (1:00 PM to 4:00 PM)',
    ];

    protected $fillable = ['service_type', 'preferred_date', 'preferred_time', 'concern'];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'scheduled_date' => 'date',
            'handled_at' => 'datetime',
        ];
    }

    public function preferredTimeLabel(): string
    {
        return self::TIMES[$this->preferred_time] ?? ucfirst((string) $this->preferred_time);
    }

    public function summary(): string
    {
        return $this->service_type.' on '.$this->preferred_date->format('M j, Y');
    }
}
