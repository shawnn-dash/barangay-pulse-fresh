<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityRegistration;
use App\Models\Announcement;
use App\Support\TransactionFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Statuses that mean "the barangay is still working on it". */
    private const IN_PROGRESS = ['pending', 'under_review', 'in_progress', 'scheduled', 'rescheduled'];

    /** Statuses that mean "good news". */
    private const READY = ['approved', 'completed', 'resolved'];

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $recent = TransactionFeed::forResident($user)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // Only this resident's own records (TransactionFeed is always limited to the given user).
        $stats = [
            'in_progress' => TransactionFeed::forResident($user)->whereIn('status', self::IN_PROGRESS)->count(),
            'ready' => TransactionFeed::forResident($user)->whereIn('status', self::READY)->count(),
            'upcoming_events' => ActivityRegistration::query()
                ->where('user_id', $user->id)
                ->where('status', 'registered')
                ->whereHas('activity', fn ($q) => $q->whereNull('cancelled_at')->where('starts_at', '>=', now()))
                ->count(),
        ];

        // Same visibility rules as the Announcements / Activities pages: published, own barangay, addressed to this resident.
        $announcements = Announcement::query()->visibleTo($user)
            ->orderByDesc('is_urgent')->orderByDesc('published_at')->limit(3)->get();

        $events = Activity::query()->visibleTo($user)
            ->whereNull('cancelled_at')->where('starts_at', '>=', now())
            ->orderBy('starts_at')->limit(3)->get();

        return view('resident.dashboard', compact('recent', 'stats', 'announcements', 'events'));
    }
}
