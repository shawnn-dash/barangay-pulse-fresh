<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\CoordinationRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Barangay Network: a read-only directory of the other barangays and their PUBLIC profile.
 *
 * Only information a barangay has already published for residents is shown here
 * (published announcements for everyone, open events, published projects) plus its contact details.
 * Residents, transactions, drafts, purok- or youth-targeted posts and the Freedom Wall are never exposed.
 */
class NetworkController extends Controller
{
    public function index(Request $request): View
    {
        $myId = (int) $request->user()->barangay_id;
        $search = trim((string) $request->query('q', ''));

        $barangays = Barangay::query()->active()->where('id', '!=', $myId)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('municipality', 'like', '%'.$search.'%')
                ->orWhere('province', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->get();

        $ids = $barangays->pluck('id');

        // Public headline numbers per barangay (counts only).
        $residents = User::query()->whereIn('role', User::RESIDENT_ROLES)->where('is_active', true)->whereIn('barangay_id', $ids)
            ->selectRaw('barangay_id, count(*) as total')->groupBy('barangay_id')->pluck('total', 'barangay_id');
        $projects = Project::query()->published()->where('phase', 'ongoing')->whereIn('barangay_id', $ids)
            ->selectRaw('barangay_id, count(*) as total')->groupBy('barangay_id')->pluck('total', 'barangay_id');
        $events = Activity::query()->published()->whereNull('cancelled_at')->where('participation', 'open')->where('starts_at', '>=', now())->whereIn('barangay_id', $ids)
            ->selectRaw('barangay_id, count(*) as total')->groupBy('barangay_id')->pluck('total', 'barangay_id');

        // How many conversations are already open between me and each of them.
        $open = CoordinationRequest::query()->involving($myId)->whereIn('status', CoordinationRequest::OPEN)->get(['from_barangay_id', 'to_barangay_id'])
            ->groupBy(fn ($r) => $r->from_barangay_id === $myId ? $r->to_barangay_id : $r->from_barangay_id)
            ->map->count();

        return view('admin.network', [
            'barangays' => $barangays,
            'residents' => $residents,
            'projects' => $projects,
            'events' => $events,
            'open' => $open,
            'search' => $search,
            'totalOthers' => Barangay::query()->active()->where('id', '!=', $myId)->count(),
        ]);
    }

    public function show(Request $request, Barangay $barangay): View
    {
        abort_unless($barangay->isActive(), 404);

        $myId = (int) $request->user()->barangay_id;

        $announcements = Announcement::query()->published()->where('barangay_id', $barangay->id)->whereNull('audience_purok')
            ->orderByDesc('is_urgent')->orderByDesc('published_at')->limit(5)->get();

        $events = Activity::query()->published()->where('barangay_id', $barangay->id)->whereNull('cancelled_at')
            ->where('participation', 'open')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();

        $projects = Project::query()->published()->where('barangay_id', $barangay->id)
            ->orderByRaw("case phase when 'ongoing' then 0 when 'planned' then 1 else 2 end")->orderByDesc('published_at')->limit(6)->get();

        $contacts = User::query()->where('role', User::ROLE_ADMIN)->where('is_active', true)->where('barangay_id', $barangay->id)->orderBy('name')->pluck('name');

        $conversations = $barangay->id === $myId ? collect() : CoordinationRequest::query()->involving($myId)->involving($barangay->id)
            ->latest('last_message_at')->limit(4)->get();

        return view('admin.network-show', [
            'barangay' => $barangay,
            'isOwn' => $barangay->id === $myId,
            'announcements' => $announcements,
            'events' => $events,
            'projects' => $projects,
            'contacts' => $contacts,
            'conversations' => $conversations,
            'stats' => [
                'residents' => User::query()->whereIn('role', User::RESIDENT_ROLES)->where('is_active', true)->where('barangay_id', $barangay->id)->count(),
                'ongoing_projects' => Project::query()->published()->where('phase', 'ongoing')->where('barangay_id', $barangay->id)->count(),
                'upcoming_events' => $events->count(),
            ],
        ]);
    }
}
