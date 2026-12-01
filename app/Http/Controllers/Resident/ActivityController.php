<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Activities a resident may see: published, own barangay, and (for youth-only events) only
 * for Youth / SK members. Signing up needs a verified resident; nobody can book an event they
 * cannot see, a started or cancelled event, or a full one.
 */
class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $when = (string) $request->input('when');
        $category = (string) $request->input('category');
        $term = trim((string) $request->input('q'));

        $activities = Activity::query()
            ->visibleTo($user)
            ->withCount(['registrations as taken_count' => fn ($q) => $q->whereIn('status', ActivityRegistration::ACTIVE)])
            ->with(['registrations' => fn ($q) => $q->where('user_id', $user->id)])
            ->when(in_array($category, Activity::CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($when === 'upcoming', fn ($q) => $q->where('starts_at', '>=', now()))
            ->when($when === 'past', fn ($q) => $q->where('starts_at', '<', now()))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('venue', 'like', $like));
            })
            // Upcoming events first (soonest first), then past ones.
            ->orderByRaw('CASE WHEN starts_at >= ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('resident.activities.index', [
            'activities' => $activities,
            'categories' => Activity::CATEGORIES,
            'category' => $category,
            'when' => $when,
            'term' => $term,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $user = $request->user();

        $activity = Activity::query()->visibleTo($user)
            ->withCount(['registrations as taken_count' => fn ($q) => $q->whereIn('status', ActivityRegistration::ACTIVE)])
            ->findOrFail($id);

        $registration = ActivityRegistration::query()->where('activity_id', $activity->id)->where('user_id', $user->id)->first();

        return view('resident.activities.show', compact('activity', 'registration'));
    }

    public function register(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $visible = Activity::query()->visibleTo($user)->findOrFail($id);

        [$flash, $message] = DB::transaction(function () use ($visible, $user) {
            // Lock the row so two people cannot take the last place at the same moment.
            $activity = Activity::query()->lockForUpdate()->findOrFail($visible->id);

            if ($activity->isCancelled()) {
                return ['warning', 'This event has been cancelled.'];
            }
            if ($activity->hasStarted()) {
                return ['warning', 'Registration is closed because the event has already started.'];
            }

            $existing = ActivityRegistration::query()->where('activity_id', $activity->id)->where('user_id', $user->id)->first();

            if ($existing && in_array($existing->status, ActivityRegistration::ACTIVE, true)) {
                return ['warning', 'You are already registered for this event.'];
            }
            if ($activity->isFull()) {
                return ['warning', 'Sorry, this event is already full.'];
            }

            if ($existing) {
                $existing->status = 'registered';   // signing up again after cancelling
                $existing->save();
            } else {
                $registration = new ActivityRegistration;
                $registration->forceFill([
                    'reference_no' => ActivityRegistration::newReference(),
                    'activity_id' => $activity->id,
                    'user_id' => $user->id,
                    'barangay_id' => $activity->barangay_id,
                    'status' => 'registered',
                ])->save();
            }

            return ['status', "You are registered for \"{$activity->title}\"."];
        });

        return redirect()->route('resident.activities.show', $visible->id)->with($flash, $message);
    }

    public function unregister(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $activity = Activity::query()->visibleTo($user)->findOrFail($id);

        $registration = ActivityRegistration::query()->where('activity_id', $activity->id)->where('user_id', $user->id)->firstOrFail();

        if ($registration->status !== 'registered' || $activity->hasStarted()) {
            return redirect()->route('resident.activities.show', $activity->id)
                ->with('warning', 'This registration can no longer be cancelled.');
        }

        $registration->status = 'cancelled';
        $registration->save();

        return redirect()->route('resident.activities.show', $activity->id)->with('status', 'Your registration is cancelled.');
    }
}
