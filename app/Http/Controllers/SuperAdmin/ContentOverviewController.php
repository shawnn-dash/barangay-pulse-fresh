<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\FeedbackPost;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Platform-wide, read-mostly view of barangay content. The Super Admin can browse everything
 * and moderate (archive content, hide a Freedom Wall post), never edit a barangay's own
 * wording. Every moderation action is written to the audit log with the barangay it touched.
 */
class ContentOverviewController extends Controller
{
    private const TYPES = [
        'announcements' => [Announcement::class, 'Announcements'],
        'activities' => [Activity::class, 'Activities'],
        'projects' => [Project::class, 'Projects'],
        'feedback' => [FeedbackPost::class, 'Freedom Wall'],
    ];

    public function index(Request $request): View
    {
        $type = array_key_exists((string) $request->input('type'), self::TYPES) ? (string) $request->input('type') : 'announcements';
        $class = self::TYPES[$type][0];
        $barangayId = $request->integer('barangay') ?: null;
        $status = (string) $request->input('status');
        $term = trim((string) $request->input('q'));
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query = $class::query()->with('barangay:id,name')->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId));

        if ($type === 'feedback') {
            $query->with('author:id,name')
                ->withCount(['reports as open_reports_count' => fn ($q) => $q->whereNull('resolved_at')])
                ->when($status === 'hidden', fn ($q) => $q->where('is_hidden', true))
                ->when($status === 'visible', fn ($q) => $q->where('is_hidden', false))
                ->when($term !== '', fn ($q) => $q->where('message', 'like', $like));
        } else {
            $query->when(in_array($status, ['draft', 'published', 'archived'], true), fn ($q) => $q->where('status', $status))
                ->when($term !== '', fn ($q) => $q->where('title', 'like', $like));
        }

        return view('superadmin.content.index', [
            'records' => $query->latest('id')->paginate(15)->withQueryString(),
            'types' => array_map(fn ($t) => $t[1], self::TYPES),
            'type' => $type,
            'barangays' => Barangay::orderBy('name')->get(['id', 'name']),
            'barangayId' => $barangayId,
            'status' => $status,
            'term' => $term,
        ]);
    }

    public function archive(Request $request, string $type, string $id): RedirectResponse
    {
        abort_unless(in_array($type, ['announcements', 'activities', 'projects'], true), 404);

        $record = self::TYPES[$type][0]::query()->findOrFail($id);

        if ($record->isArchived()) {
            return back()->with('warning', 'This is already archived.');
        }

        DB::transaction(function () use ($type, $record) {
            $record->archive();

            ActivityLog::record('content.archived_by_superadmin', "Super Admin archived {$type} #{$record->id} \"{$record->title}\".", $record, $record->barangay_id);
        });

        return back()->with('status', 'Archived. The barangay keeps the record, but residents can no longer see it.');
    }

    public function hideFeedback(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $post = FeedbackPost::query()->findOrFail($id);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Please give a reason for hiding this post.']);

        if ($post->is_hidden) {
            return back()->with('warning', 'This post is already hidden.');
        }

        DB::transaction(function () use ($admin, $post, $data) {
            $post->forceFill(['is_hidden' => true, 'hidden_reason' => $data['reason'], 'hidden_by' => $admin->id])->save();
            $post->openReports()->update(['resolved_at' => now()]);

            ActivityLog::record('content.feedback_hidden_by_superadmin', "Super Admin hid feedback #{$post->id}: {$data['reason']}", $post, $post->barangay_id);
        });

        return back()->with('status', 'The post is hidden from the wall.');
    }
}
