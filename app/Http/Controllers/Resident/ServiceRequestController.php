<?php

namespace App\Http\Controllers\Resident;

use App\Models\ServiceRequest;
use App\Support\ServiceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Certificates and programs: indigency, clearance, business permit, scholarship, senior ID. */
class ServiceRequestController extends TransactionController
{
    protected function model(): string
    {
        return ServiceRequest::class;
    }

    protected function name(): string
    {
        return 'service-requests';
    }

    protected function title(): string
    {
        return 'Service Request';
    }

    protected function formView(): string
    {
        return 'transactions.forms.service';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.service';
    }

    protected function prefix(array $data): string
    {
        return ServiceCatalog::prefix($data['service_type']);
    }

    public function create(Request $request): View
    {
        // The service comes from the link the resident clicked (?type=indigency).
        abort_unless(ServiceCatalog::get((string) $request->query('type')), 404);

        return parent::create($request);
    }

    protected function formData(Request $request, ?Model $record): array
    {
        $type = $record?->service_type ?? (string) $request->query('type');

        return ['type' => $type, 'config' => ServiceCatalog::get($type) ?? []];
    }

    protected function rules(Request $request, ?Model $record): array
    {
        // On edit the service type is fixed; on create it must be one of the catalog entries.
        $type = $record?->service_type ?? (string) $request->input('service_type');
        $config = ServiceCatalog::get($type) ?? [];

        $rules = [
            'purpose' => ['required', 'string', 'max:255'],
            'details' => [($config['details_required'] ?? false) ? 'required' : 'nullable', 'string', 'max:1000'],
            'copies' => [($config['copies'] ?? false) ? 'required' : 'nullable', 'integer', 'min:1', 'max:5'],
            'household_members' => ['nullable', 'integer', 'min:1', 'max:50'],
            'monthly_income' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ];

        if ($record === null) {
            $rules['service_type'] = ['required', Rule::in(ServiceCatalog::keys())];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'details.required' => 'Please fill in the required information for this service.',
            'copies.required' => 'Please enter how many copies you need.',
        ];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        $type = $record?->service_type ?? $data['service_type'];
        $config = ServiceCatalog::get($type) ?? [];

        $data['service_type'] = $type;
        $data['copies'] = ($config['copies'] ?? false) ? ($data['copies'] ?? 1) : 1;

        // Income details only exist for the Certificate of Indigency.
        if (! ($config['income'] ?? false)) {
            $data['household_members'] = null;
            $data['monthly_income'] = null;
        }

        return $data;
    }
}
