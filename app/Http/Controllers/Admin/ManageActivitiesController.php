<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notifier;

use App\Models\ActivityLog;
use App\Models\Activity;
use App\Models\ActivityRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageActivitiesController extends ManagesContent
{
    protected function model(): string
    {
        return Activity::class;
    }

    protected function name(): string
    {
        return 'activities';
    }

    protected function title(): string
    {
        return 'Activities & Events';
    }

    protected function logKey(): string
    {
        return 'activity';
    }

    protected function creatorColumn(): string
    {
        return 'created_by';
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Activity::CATEGORIES)],
            'participation' => ['required', Rule::in(array_keys(Activity::PARTICIPATION))],
            'start_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'venue' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'banner' => self::bannerRules(),
        ];
    }

    /** Builds the real start / end moments from the date and time inputs and checks them. */
    protected function prepare(Request $request, array $data, ?Model $record): array
    {
        $startsAt = Carbon::parse($data['start_date'].' '.$data['start_time']);
        $endsAt = null;

        if (! empty($data['end_date']) || ! empty($data['end_time'])) {
            $endsAt = Carbon::parse(($data['end_date'] ?? $data['start_date']).' '.($data['end_time'] ?? '23:59'));

            if ($endsAt->lte($startsAt)) {
                throw ValidationException::withMessages(['end_time' => 'The event must end after it starts.']);
            }
        }

        // A new event must start in the future (an existing one may be edited after the fact).
        if ($record === null && $startsAt->isPast()) {
            throw ValidationException::withMessages(['start_date' => 'The start date and time must be in the future.']);
        }

        $capacity = isset($data['capacity']) ? (int) $data['capacity'] : null;

        if ($record !== null && $capacity !== null && $capacity < $record->takenCount()) {
            throw ValidationException::withMessages([
                'capacity' => "Capacity cannot be lower than the {$record->takenCount()} registration(s) already taken.",
            ]);
        }

        return array_merge($data, ['starts_at' => $startsAt, 'ends_at' => $endsAt, 'capacity' => $capacity]);
    }

    protected function formData(Request $request, ?Model $record): array
    {
        return ['categories' => Activity::CATEGORIES, 'participation' => Activity::PARTICIPATION];
    }

    protected function search(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('venue', 'like', $like));
    }

    protected function filter(Builder $query, Request $request): Builder
    {
        $category = (string) $request->input('category');
        $when = (string) $request->input('when');

        return $query
            ->when(in_array($category, Activity::CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($when === 'upcoming', fn ($q) => $q->where('starts_at', '>=', now()))
            ->when($when === 'past', fn ($q) => $q->where('starts_at', '<', now()));
    }

    protected function indexQuery(Builder $query): Builder
    {
        return $query->withCount(['registrations as taken_count' => fn ($q) => $q->whereIn('status', ActivityRegistration::ACTIVE)])
            ->orderByDesc('starts_at');
    }

    protected function indexData(Request $request, Builder $base): array
    {
        return [
            'categories' => Activity::CATEGORIES,
            'category' => (string) $request->input('category'),
            'when' => (string) $request->input('when'),
        ];
    }

    // ---------------------------------------------------------------- Participants and attendance

    public function participants(Request $request, string $id): View
    {
        $activity = $this->find($request, $id);
        $status = (string) $request->input('status');

        $registrations = $activity->registrations()
            ->with('user:id,name,email,phone,purok,role,avatar_path')
            ->when(in_array($status, ActivityRegistration::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = $activity->registrations()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.activities.participants', compact('activity', 'registrations', 'counts', 'status'));
    }

    public function attendance(Request $request, string $id, string $registration): RedirectResponse
    {
        $admin = $request->user();
        $activity = $this->find($request, $id);

        $data = $request->validate(['status' => ['required', Rule::in(['registered', 'attended', 'absent'])]]);
        $row = $activity->registrations()->findOrFail($registration);

        if ($activity->isCancelled()) {
            return back()->with('warning', 'This event was cancelled, so attendance cannot be recorded.');
        }

        if (! $activity->hasStarted()) {
            return back()->with('warning', 'Attendance can be recorded once the event has started.');
        }

        if ($row->status === 'cancelled') {
            return back()->with('warning', 'This registration was cancelled by the resident.');
        }

        DB::transaction(function () use ($admin, $activity, $row, $data) {
            $row->status = $data['status'];
            $row->save();

            ActivityLog::record('activity.attendance', "{$row->reference_no} marked {$row->status} for \"{$activity->title}\".", $activity, $admin->barangay_id);
        });

        return back()->with('status', 'Attendance saved.');
    }

    public function cancelEvent(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $activity = $this->find($request, $id);

        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:255']],
            ['reason.required' => 'Please tell residents why the event is cancelled.']
        );

        if ($activity->isCancelled()) {
            return back()->with('warning', 'This event is already cancelled.');
        }

        DB::transaction(function () use ($admin, $activity, $data) {
            $activity->forceFill(['cancelled_at' => now(), 'cancellation_reason' => $data['reason']])->save();

            ActivityLog::record('activity.cancelled', "Cancelled event \"{$activity->title}\": {$data['reason']}", $activity, $admin->barangay_id);

            Notifier::send(
                $activity->registrations()->pluck('user_id'), 'activities',
                'Event cancelled: '.$activity->title, $data['reason'],
                route('resident.activities.show', $activity->id, false), (int) $activity->barangay_id,
            );
        });

        return back()->with('status', 'The event is cancelled. Residents will see the reason.');
    }
}
