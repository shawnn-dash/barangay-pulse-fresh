<?php

namespace App\Http\Controllers\Resident;

use App\Models\BlotterReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlotterController extends TransactionController
{
    protected function model(): string
    {
        return BlotterReport::class;
    }

    protected function name(): string
    {
        return 'blotter';
    }

    protected function title(): string
    {
        return 'Blotter Report';
    }

    protected function formView(): string
    {
        return 'transactions.forms.blotter';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.blotter';
    }

    protected function prefix(array $data): string
    {
        return 'BLT';
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'incident_type' => ['required', Rule::in(BlotterReport::INCIDENT_TYPES)],
            'incident_date' => ['required', 'date', 'before_or_equal:today', 'after:2000-01-01'],
            'incident_time' => ['nullable', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'respondent_name' => ['nullable', 'string', 'max:255'],
            'respondent_address' => ['nullable', 'string', 'max:255'],
            'witnesses' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'incident_date.before_or_equal' => 'The incident date cannot be in the future.',
            'description.min' => 'Please describe what happened in at least 20 characters.',
        ];
    }
}
