<?php

namespace App\Http\Controllers\Resident;

use App\Support\ImageStore;
use App\Models\CommunityReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CommunityReportController extends TransactionController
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
        return 'Community Report';
    }

    protected function formView(): string
    {
        return 'transactions.forms.report';
    }

    protected function detailsView(): string
    {
        return 'transactions.details.report';
    }

    protected function prefix(array $data): string
    {
        return 'RPT';
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'category' => ['required', Rule::in(CommunityReport::CATEGORIES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'location' => ['required', 'string', 'max:255'],
            // Photos only (SVG is rejected by `image`), real MIME type checked, 2 MB max.
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'attachment.image' => 'The attachment must be a photo (JPG, PNG or WebP).',
            'attachment.mimes' => 'The attachment must be a JPG, PNG or WebP photo.',
            'attachment.dimensions' => 'The photo is too large in pixels. Please use one under 6000 x 6000.',
            'attachment.max' => 'The photo may not be larger than 2 MB.',
        ];
    }

    protected function beforeSave(Model $record, Request $request, array $data): void
    {
        if ($request->hasFile('attachment')) {
            // Re-encoded (EXIF/GPS stripped, size capped), private disk, random file name:
            // the original file, its name and its path are never kept or exposed.
            $new = ImageStore::store($request->file('attachment'), 'community-reports', 1600, 'attachment');
            ImageStore::delete($record->attachment_path);
            $record->attachment_path = $new;
        }
    }

    /** The photo is served only to its owner (admins have their own, barangay-checked route). */
    public function attachment(Request $request, string $reference): Response
    {
        $record = $this->own($request, $reference);
        Gate::authorize('viewOwn', $record);
        abort_unless($record->attachment_path && Storage::disk('local')->exists($record->attachment_path), 404);

        return Storage::disk('local')->response($record->attachment_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
