<?php

namespace App\Http\Controllers\Admin;

use App\Models\CommunityReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ManageReportsController extends ManagesTransactions
{
    protected function model(): string
    {
        return CommunityReport::class;
    }

    protected function name(): string
    {
        return 'reports';
    }

    protected function title(): string
    {
        return 'Community Reports';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.report';
    }

    protected function logKey(): string
    {
        return 'community_report';
    }

    protected function typeColumn(): ?string
    {
        return 'category';
    }

    protected function typeOptions(): array
    {
        return array_combine(CommunityReport::CATEGORIES, CommunityReport::CATEGORIES);
    }

    /** The photo is served only to an admin of the report's own barangay. */
    public function attachment(Request $request, string $id): Response
    {
        $record = $this->find($request, $id);
        abort_unless($record->attachment_path && Storage::disk('local')->exists($record->attachment_path), 404);

        return Storage::disk('local')->response($record->attachment_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
