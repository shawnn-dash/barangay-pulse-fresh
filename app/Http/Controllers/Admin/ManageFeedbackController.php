<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Str;

use App\Support\Notifier;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\FeedbackPost;
use App\Models\FeedbackReply;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Moderation of the barangay's Freedom Wall: reply officially, track concerns, hide posts
 * that break the rules and review reports. Own barangay only; nothing is hard-deleted.
 */
class ManageFeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();
        $base = FeedbackPost::query()->where('barangay_id', $admin->barangay_id);

        $type = array_key_exists((string) $request->input('type'), FeedbackPost::TYPES) ? (string) $request->input('type') : '';
        $status = in_array($request->input('status'), FeedbackPost::STATUSES, true) ? (string) $request->input('status') : '';
        $flag = in_array($request->input('flag'), ['reported', 'hidden'], true) ? (string) $request->input('flag') : '';
        $sort = $request->input('sort') === 'rating' ? 'rating' : 'newest';
        $term = trim((string) $request->input('q'));

        $posts = (clone $base)
            ->with('author:id,name,purok,avatar_path')
            ->withCount(['replies', 'likes', 'reports as open_reports_count' => fn ($q) => $q->whereNull('resolved_at')])
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($flag === 'hidden', fn ($q) => $q->where('is_hidden', true))
            ->when($flag === 'reported', fn ($q) => $q->whereHas('reports', fn ($r) => $r->whereNull('resolved_at')))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('message', 'like', $like)->orWhereHas('author', fn ($a) => $a->where('name', 'like', $like)));
            })
            ->when($sort === 'rating', fn ($q) => $q->orderByRaw('rating IS NULL')->orderByDesc('rating')->latest('id'), fn ($q) => $q->latest('id'))
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'total' => (clone $base)->count(),
            'unresolved' => (clone $base)->whereIn('status', ['open', 'in_review'])->count(),
            'reported' => (clone $base)->whereHas('reports', fn ($r) => $r->whereNull('resolved_at'))->count(),
            'hidden' => (clone $base)->where('is_hidden', true)->count(),
            'rating' => (clone $base)->whereNotNull('rating')->avg('rating'),
        ];

        return view('admin.feedback.index', [
            'posts' => $posts,
            'summary' => $summary,
            'trend' => $this->weeklyVolume((clone $base)),
            'types' => FeedbackPost::TYPES,
            'statuses' => FeedbackPost::STATUSES,
            'type' => $type, 'status' => $status, 'flag' => $flag, 'sort' => $sort, 'term' => $term,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $post = $this->find($request, $id);
        $post->load(['author:id,name,email,phone,purok,avatar_path', 'replies.author:id,name,role,avatar_path', 'reports.reporter:id,name'])->loadCount('likes');

        return view('admin.feedback.show', compact('post'));
    }

    public function reply(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $post = $this->find($request, $id);

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1000']], ['body.required' => 'Please write your reply.']);

        DB::transaction(function () use ($admin, $post, $data) {
            $reply = new FeedbackReply(['body' => $data['body']]);
            $reply->feedback_post_id = $post->id;
            $reply->user_id = $admin->id;
            $reply->is_official = true;
            $reply->save();

            ActivityLog::record('feedback.replied', "Official reply on feedback #{$post->id}.", $post, $admin->barangay_id);

            Notifier::send([$post->user_id], 'feedback', 'The barangay replied to your post', Str::limit($data['body'], 120), route('resident.feedback.index', [], false).'#post-'.$post->id, (int) $post->barangay_id, $admin->id);
        });

        return back()->with('status', 'Official reply posted.');
    }

    public function setStatus(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $post = $this->find($request, $id);

        if (! $post->isTracked()) {
            return back()->with('warning', 'Only concerns and suggestions are tracked by status.');
        }

        $data = $request->validate(['status' => ['required', Rule::in(FeedbackPost::STATUSES)]]);

        DB::transaction(function () use ($admin, $post, $data) {
            $post->forceFill(['status' => $data['status']])->save();
            ActivityLog::record('feedback.status_changed', "Feedback #{$post->id} set to {$data['status']}.", $post, $admin->barangay_id);

            Notifier::send([$post->user_id], 'feedback', 'Your feedback is now '.str_replace('_', ' ', $data['status']), Str::limit($post->message, 100), route('resident.feedback.index', [], false).'#post-'.$post->id, (int) $post->barangay_id, $admin->id);
        });

        return back()->with('status', 'Status updated.');
    }

    public function hide(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $post = $this->find($request, $id);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Please give a reason for hiding this post.']);

        if ($post->is_hidden) {
            return back()->with('warning', 'This post is already hidden.');
        }

        DB::transaction(function () use ($admin, $post, $data) {
            $post->forceFill(['is_hidden' => true, 'hidden_reason' => $data['reason'], 'hidden_by' => $admin->id])->save();
            $post->openReports()->update(['resolved_at' => now()]);   // the reports have been acted on

            ActivityLog::record('feedback.hidden', "Hid feedback #{$post->id}: {$data['reason']}", $post, $admin->barangay_id);

            Notifier::send([$post->user_id], 'feedback', 'Your post was hidden by the barangay', $data['reason'], route('resident.feedback.index', [], false), (int) $post->barangay_id, $admin->id);
        });

        return back()->with('status', 'The post is hidden from the wall.');
    }

    public function unhide(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $post = $this->find($request, $id);

        if (! $post->is_hidden) {
            return back()->with('warning', 'This post is not hidden.');
        }

        DB::transaction(function () use ($admin, $post) {
            $post->forceFill(['is_hidden' => false, 'hidden_reason' => null, 'hidden_by' => null])->save();
            ActivityLog::record('feedback.unhidden', "Restored feedback #{$post->id} to the wall.", $post, $admin->barangay_id);
        });

        return back()->with('status', 'The post is back on the wall.');
    }

    public function dismissReports(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $post = $this->find($request, $id);

        DB::transaction(function () use ($admin, $post) {
            $post->openReports()->update(['resolved_at' => now()]);
            ActivityLog::record('feedback.reports_dismissed', "Dismissed reports on feedback #{$post->id}.", $post, $admin->barangay_id);
        });

        return back()->with('status', 'Reports dismissed. The post stays on the wall.');
    }

    public function destroyReply(Request $request, string $id, string $reply): RedirectResponse
    {
        $admin = $request->user();
        $post = $this->find($request, $id);

        $row = $post->replies()->findOrFail($reply);

        DB::transaction(function () use ($admin, $post, $row) {
            $row->delete();   // soft delete
            ActivityLog::record('feedback.reply_removed', "Removed a reply on feedback #{$post->id}.", $post, $admin->barangay_id);
        });

        return back()->with('status', 'The reply was removed.');
    }

    /** Only a post of the admin's own barangay, or 404; then the policy double-checks. */
    private function find(Request $request, string $id): FeedbackPost
    {
        $post = FeedbackPost::query()->where('barangay_id', $request->user()->barangay_id)->findOrFail($id);
        Gate::authorize('manage', $post);

        return $post;
    }

    /** Posts per week for the last six weeks (oldest first). */
    private function weeklyVolume($base): array
    {
        $start = now()->startOfWeek()->subWeeks(5);
        $weeks = [];
        for ($i = 0; $i < 6; $i++) {
            $weeks[$start->copy()->addWeeks($i)->format('Y-m-d')] = ['label' => $start->copy()->addWeeks($i)->format('M j'), 'total' => 0];
        }

        $base->where('created_at', '>=', $start)->pluck('created_at')->each(function ($createdAt) use (&$weeks) {
            $key = $createdAt->copy()->startOfWeek()->format('Y-m-d');
            if (isset($weeks[$key])) {
                $weeks[$key]['total']++;
            }
        });

        return array_values($weeks);
    }
}
