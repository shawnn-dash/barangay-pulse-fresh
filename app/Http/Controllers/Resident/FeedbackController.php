<?php

namespace App\Http\Controllers\Resident;

use Illuminate\Support\Str;

use App\Support\Notifier;

use App\Http\Controllers\Controller;
use App\Models\FeedbackPost;
use App\Models\FeedbackReply;
use App\Models\FeedbackReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The Freedom Wall of one barangay. Residents read it freely; posting, replying, liking and
 * reporting need a verified resident. People can edit or delete only their OWN posts and
 * replies (a delete is a soft delete). Anonymous posts hide the author from other residents.
 */
class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $type = array_key_exists((string) $request->input('type'), FeedbackPost::TYPES) ? (string) $request->input('type') : '';
        $term = trim((string) $request->input('q'));

        $posts = FeedbackPost::query()
            ->onWall($user)
            ->with(['author:id,name,purok,avatar_path', 'replies.author:id,name,role,avatar_path'])
            ->withCount(['likes', 'replies'])
            ->withExists(['likes as liked_by_me' => fn ($q) => $q->where('users.id', $user->id)])
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($term !== '', fn ($q) => $q->where('message', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('resident.feedback.index', [
            'posts' => $posts,
            'types' => FeedbackPost::TYPES,
            'type' => $type,
            'term' => $term,
            'topics' => $this->popularTopics($user),
            'neighbors' => $this->activeNeighbors($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(FeedbackPost::TYPES))],
            'message' => ['required', 'string', 'min:3', 'max:1000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $post = new FeedbackPost(Arr::only($data, ['type', 'message', 'rating']));
        $post->is_anonymous = $request->boolean('is_anonymous');
        $post->barangay_id = (int) $user->barangay_id;   // always the resident's own barangay
        $post->user_id = $user->id;
        $post->status = $post->isTracked() ? 'open' : null;
        $post->save();

        Notifier::wallPostCreated($post, $user);

        return redirect()->route('resident.feedback.index')->with('status', 'Your post is on the wall.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $post = $this->ownPost($request, $id);

        if (! $post->isEditable()) {
            return back()->with('warning', 'This post can no longer be edited because it has a reply, was resolved or was hidden.');
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'min:3', 'max:1000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $post->fill(['message' => $data['message'], 'rating' => $data['rating'] ?? null]);
        $post->is_anonymous = $request->boolean('is_anonymous');
        $post->save();

        return back()->with('status', 'Your post was updated.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->ownPost($request, $id)->delete();   // soft delete: the barangay keeps its records

        return back()->with('status', 'Your post was deleted.');
    }

    public function reply(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $post = $this->wallPost($request, $id);

        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:500']]);

        $reply = new FeedbackReply(['body' => $data['body']]);
        $reply->feedback_post_id = $post->id;
        $reply->user_id = $user->id;
        $reply->is_official = false;
        $reply->save();

        // The post's owner hears about it (not when they reply to themselves).
        Notifier::send([$post->user_id], 'feedback', $user->name.' replied to your post', Str::limit($data['body'], 120), route('resident.feedback.index', [], false).'#post-'.$post->id, (int) $post->barangay_id, $user->id);

        return back()->with('status', 'Reply posted.');
    }

    public function destroyReply(Request $request, string $id, string $reply): RedirectResponse
    {
        $post = $this->wallPost($request, $id);

        // Only the author of a reply can remove it, otherwise it simply does not exist for them.
        $post->replies()->where('user_id', $request->user()->id)->findOrFail($reply)->delete();

        return back()->with('status', 'Your reply was removed.');
    }

    public function like(Request $request, string $id): RedirectResponse
    {
        $post = $this->wallPost($request, $id);
        $post->likes()->toggle($request->user()->id);

        return back();
    }

    public function report(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $post = $this->wallPost($request, $id);

        if ((int) $post->user_id === (int) $user->id) {
            return back()->with('warning', 'You cannot report your own post. You can delete it instead.');
        }

        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:255']],
            ['reason.required' => 'Please tell us what is wrong with this post.']
        );

        if ($post->reports()->where('user_id', $user->id)->exists()) {
            return back()->with('warning', 'You already reported this post. The barangay will review it.');
        }

        $report = new FeedbackReport(['reason' => $data['reason']]);
        $report->feedback_post_id = $post->id;
        $report->user_id = $user->id;
        $report->save();

        $reportTitle = 'A Freedom Wall post was reported';
        Notifier::send(Notifier::adminsOf((int) $post->barangay_id), 'feedback', $reportTitle, $data['reason'], route('admin.feedback.show', $post->id, false), (int) $post->barangay_id);
        Notifier::send(Notifier::superAdmins(), 'content', $reportTitle, $data['reason'], route('superadmin.content.index', [], false), (int) $post->barangay_id);

        return back()->with('status', 'Thank you. The barangay admins will review this post.');
    }

    /** A post on this resident's own wall (own barangay, not hidden), or 404. */
    private function wallPost(Request $request, string $id): FeedbackPost
    {
        $post = FeedbackPost::query()->onWall($request->user())->findOrFail($id);
        Gate::authorize('view', $post);

        return $post;
    }

    /** The resident's own post, or 404. */
    private function ownPost(Request $request, string $id): FeedbackPost
    {
        $post = FeedbackPost::query()
            ->where('user_id', $request->user()->id)
            ->where('barangay_id', $request->user()->barangay_id)
            ->findOrFail($id);
        Gate::authorize('author', $post);

        return $post;
    }

    /** Most-used #hashtags among the latest visible posts of this barangay. */
    private function popularTopics($user): array
    {
        $counts = [];

        FeedbackPost::query()->onWall($user)->latest('id')->limit(200)->pluck('message')->each(function (string $message) use (&$counts) {
            preg_match_all('/#([\p{L}\p{N}_]{2,30})/u', $message, $found);
            foreach (array_unique(array_map('mb_strtolower', $found[1])) as $tag) {
                $counts[$tag] = ($counts[$tag] ?? 0) + 1;
            }
        });

        arsort($counts);

        return array_slice($counts, 0, 5, true);
    }

    /** Residents who posted most in the last 7 days. Anonymous posts never count towards a name. */
    private function activeNeighbors($user)
    {
        return FeedbackPost::query()
            ->onWall($user)
            ->where('is_anonymous', false)
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('user_id, count(*) as total')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(3)
            ->with('author:id,name,purok,avatar_path')
            ->get();
    }
}
