<?php

namespace App\Http\Controllers\Admin;

use App\Models\ServiceRequest;
use App\Support\ServiceCatalog;

class ManageServiceRequestsController extends ManagesTransactions
{
    protected function model(): string
    {
        return ServiceRequest::class;
    }

    protected function name(): string
    {
        return 'services';
    }

    protected function title(): string
    {
        return 'Service Requests';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.service';
    }

    protected function logKey(): string
    {
        return 'service_request';
    }

    protected function typeColumn(): ?string
    {
        return 'service_type';
    }

    protected function typeOptions(): array
    {
        return array_map(fn ($t) => $t['label'], ServiceCatalog::TYPES);
    }
}
