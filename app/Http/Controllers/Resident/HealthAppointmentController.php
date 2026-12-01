<?php

namespace App\Http\Controllers\Resident;

use App\Models\HealthAppointment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HealthAppointmentController extends TransactionController
{
    protected function model(): string
    {
        return HealthAppointment::class;
    }

    protected function name(): string
    {
        return 'health';
    }

    protected function title(): string
    {
        return 'Health Appointment';
    }

    protected function formView(): string
    {
        return 'transactions.forms.health';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.health';
    }

    protected function prefix(array $data): string
    {
        return 'HLT';
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'service_type' => ['required', Rule::in(HealthAppointment::SERVICES)],
            'preferred_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:+60 days'],
            'preferred_time' => ['required', Rule::in(array_keys(HealthAppointment::TIMES))],
            'concern' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'preferred_date.after_or_equal' => 'Please choose today or a later date.',
            'preferred_date.before_or_equal' => 'Appointments can be requested up to 60 days ahead.',
        ];
    }
}
