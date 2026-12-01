<?php

namespace App\Http\Controllers\Admin;

use App\Models\HealthAppointment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ManageAppointmentsController extends ManagesTransactions
{
    protected function model(): string
    {
        return HealthAppointment::class;
    }

    protected function name(): string
    {
        return 'appointments';
    }

    protected function title(): string
    {
        return 'Health Appointments';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.health';
    }

    protected function extrasView(): ?string
    {
        return 'admin.transactions.extras.health';
    }

    protected function logKey(): string
    {
        return 'health_appointment';
    }

    protected function typeColumn(): ?string
    {
        return 'service_type';
    }

    protected function typeOptions(): array
    {
        return array_combine(HealthAppointment::SERVICES, HealthAppointment::SERVICES);
    }

    protected function extraRules(Request $request, Model $record, string $to): array
    {
        $needsSchedule = in_array($to, ['approved', 'rescheduled'], true);

        return [
            'scheduled_date' => [$needsSchedule ? 'required' : 'nullable', 'date', 'after_or_equal:today'],
            'scheduled_time' => [$needsSchedule ? 'required' : 'nullable', 'date_format:H:i'],
        ];
    }

    protected function extraAttributes(array $data, Model $record, string $to): array
    {
        if (! in_array($to, ['approved', 'rescheduled'], true)) {
            return [];
        }

        return ['scheduled_date' => $data['scheduled_date'], 'scheduled_time' => $data['scheduled_time']];
    }
}
