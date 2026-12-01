<?php

namespace App\Http\Controllers\Admin;

use App\Models\BlotterReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ManageBlotterController extends ManagesTransactions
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
        return 'Blotter Reports';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.blotter';
    }

    protected function extrasView(): ?string
    {
        return 'admin.transactions.extras.blotter';
    }

    protected function logKey(): string
    {
        return 'blotter_report';
    }

    protected function typeColumn(): ?string
    {
        return 'incident_type';
    }

    protected function typeOptions(): array
    {
        return array_combine(BlotterReport::INCIDENT_TYPES, BlotterReport::INCIDENT_TYPES);
    }

    protected function extraRules(Request $request, Model $record, string $to): array
    {
        return [
            // A hearing needs a date and time in the future.
            'hearing_at' => [$to === 'scheduled' ? 'required' : 'nullable', 'date', 'after:now'],
            // Private notes: never shown to the resident.
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function extraAttributes(array $data, Model $record, string $to): array
    {
        $extra = [];

        if ($to === 'scheduled') {
            $extra['hearing_at'] = $data['hearing_at'];
        }
        if (array_key_exists('internal_notes', $data)) {
            $extra['internal_notes'] = $data['internal_notes'];
        }

        return $extra;
    }
}
