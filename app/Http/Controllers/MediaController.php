<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves banner images kept on the private disk. A banner is visible only to people who may
 * see the record itself (see ContentPolicy), so drafts and other barangays' images stay private.
 */
class MediaController extends Controller
{
    private const TYPES = [
        'announcements' => Announcement::class,
        'activities' => Activity::class,
        'projects' => Project::class,
    ];

    public function show(Request $request, string $type, string $id): Response
    {
        $class = self::TYPES[$type] ?? null;
        abort_if($class === null, 404);

        $record = $class::query()->findOrFail($id);

        // 404 (not 403) so the existence of someone else's record is not revealed.
        abort_unless(Gate::forUser($request->user())->allows('view', $record), 404);
        abort_unless($record->banner_path && Storage::disk('local')->exists($record->banner_path), 404);

        return Storage::disk('local')->response($record->banner_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
