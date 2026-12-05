<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\CoordinationRequest;
use App\Models\FeedbackPost;
use App\Models\FeedbackReport;
use App\Models\HealthAppointment;
use App\Models\Project;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-only numbers for the dashboards (Phase 7).
 *
 * Every method takes a barangay id. `null` means "the whole platform" and is only ever passed
 * by the Super Admin dashboard; the Barangay Admin controller always passes the admin's own
 * barangay, so an admin can never see another barangay's figures.
 *
 * Queries are portable (no MySQL- or SQLite-only date functions): month buckets and response
 * times are computed in PHP from a small, date-limited set of timestamps.
 */
class BarangayAnalytics
{
    /** type key => [model, admin route-name prefix, label] */
    public const TYPES = [
        'service' => [ServiceRequest::class, 'admin.services', 'Service Request'],
        'blotter' => [BlotterReport::class, 'admin.blotter', 'Blotter Report'],
        'health' => [HealthAppointment::class, 'admin.appointments', 'Health Appointment'],
        'report' => [CommunityReport::class, 'admin.reports', 'Community Report'],
    ];

    /** Statuses in which a record still needs the barangay to act. */
    public const OPEN = [
        'service' => ['pending', 'under_review'],
        'blotter' => ['pending', 'under_review', 'scheduled'],
        'health' => ['pending', 'rescheduled'],
        'report' => ['pending', 'under_review', 'in_progress'],
    ];

    /** Plain-language grouping of every status, for the status breakdown. */
    public const STATUS_GROUPS = [
        'Waiting' => ['pending'],
        'In process' => ['under_review', 'in_progress', 'scheduled', 'rescheduled', 'approved'],
        'Done' => ['completed', 'resolved'],
        'Closed' => ['rejected', 'dismissed', 'cancelled'],
    ];

    /** A pending item older than this many days is flagged as needing attention. */
    public const ATTENTION_DAYS = 3;

    private static function scoped(Builder $query, ?int $barangayId, string $column = 'barangay_id'): Builder
    {
        return $barangayId === null ? $query : $query->where($column, $barangayId);
    }

    /** Headline counters. */
    public static function counts(?int $barangayId): array
    {
        $open = fn (string $key) => self::scoped(self::TYPES[$key][0]::query()->whereIn('status', self::OPEN[$key]), $barangayId)->count();
        $pending = fn (string $key) => self::scoped(self::TYPES[$key][0]::query()->where('status', 'pending'), $barangayId)->count();

        return [
            'residents' => self::scoped(User::query()->whereIn('role', User::RESIDENT_ROLES)->where('is_active', true), $barangayId)->count(),
            'pending_verifications' => self::scoped(User::query()->whereIn('role', User::RESIDENT_ROLES)->where('is_active', true)
                ->where('verification_status', User::VERIFICATION_PENDING), $barangayId)->count(),
            'pending_services' => $pending('service'),
            'pending_blotter' => $pending('blotter'),
            'pending_appointments' => $pending('health'),
            'pending_reports' => $pending('report'),
            'open_total' => collect(array_keys(self::TYPES))->sum($open),
            'open_reports' => $open('report'),
            'upcoming_activities' => self::scoped(Activity::query()->published()->whereNull('cancelled_at')->where('starts_at', '>=', now()), $barangayId)->count(),
            'announcements' => self::scoped(Announcement::query()->published(), $barangayId)->count(),
            'active_projects' => self::scoped(Project::query()->published()->where('phase', 'ongoing'), $barangayId)->count(),
            'open_feedback' => self::scoped(FeedbackPost::query()->where('is_hidden', false)->where('status', 'open'), $barangayId)->count(),
            'flagged_posts' => self::flaggedPosts($barangayId),
            // Inter-barangay conversations that wait for this barangay (platform-wide: all open ones).
            'coordination_waiting' => $barangayId === null
                ? CoordinationRequest::query()->whereIn('status', CoordinationRequest::OPEN)->count()
                : CoordinationRequest::query()->needingReply($barangayId)->count(),
        ];
    }

    /** Freedom Wall posts with at least one unresolved report. */
    private static function flaggedPosts(?int $barangayId): int
    {
        return FeedbackReport::query()
            ->whereNull('resolved_at')
            ->whereHas('post', fn ($q) => self::scoped($q, $barangayId))
            ->distinct('feedback_post_id')
            ->count('feedback_post_id');
    }

    /**
     * New transactions per month for the last $months months (oldest first), per type.
     *
     * @return array<int, array{label: string, month: string, total: int, by_type: array<string,int>}>
     */
    public static function monthlyTrend(?int $barangayId, int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $buckets = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->copy()->addMonths($i);
            $buckets[$m->format('Y-m')] = [
                'label' => $m->format('M'),
                'month' => $m->format('F Y'),
                'total' => 0,
                'by_type' => array_fill_keys(array_keys(self::TYPES), 0),
            ];
        }

        foreach (self::TYPES as $key => [$model]) {
            self::scoped($model::query()->where('created_at', '>=', $start), $barangayId)
                ->pluck('created_at')
                ->each(function ($createdAt) use (&$buckets, $key) {
                    $bucket = Carbon::parse($createdAt)->format('Y-m');
                    if (isset($buckets[$bucket])) {
                        $buckets[$bucket]['total']++;
                        $buckets[$bucket]['by_type'][$key]++;
                    }
                });
        }

        return array_values($buckets);
    }

    /**
     * All-time totals per transaction type.
     *
     * @return array<string, array{label: string, total: int}>
     */
    public static function byType(?int $barangayId): array
    {
        $out = [];
        foreach (self::TYPES as $key => [$model, , $label]) {
            $out[$key] = ['label' => $label, 'total' => self::scoped($model::query(), $barangayId)->count()];
        }

        return $out;
    }

    /**
     * Every transaction grouped into Waiting / In process / Done / Closed.
     *
     * @return array<string, int>
     */
    public static function statusBreakdown(?int $barangayId): array
    {
        $totals = array_fill_keys(array_keys(self::STATUS_GROUPS), 0);

        foreach (self::TYPES as [$model]) {
            $rows = self::scoped($model::query(), $barangayId)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            foreach ($rows as $status => $total) {
                foreach (self::STATUS_GROUPS as $group => $statuses) {
                    if (in_array($status, $statuses, true)) {
                        $totals[$group] += (int) $total;
                        break;
                    }
                }
            }
        }

        return $totals;
    }

    /** Average hours between submission and the first admin action, for items handled in the last 30 days. */
    public static function averageResponseHours(?int $barangayId): ?float
    {
        $hours = collect();

        foreach (self::TYPES as [$model]) {
            self::scoped($model::query()->whereNotNull('handled_at')->where('handled_at', '>=', now()->subDays(30)), $barangayId)
                ->get(['created_at', 'handled_at'])
                ->each(fn ($row) => $hours->push(max(0, $row->created_at->diffInMinutes($row->handled_at)) / 60));
        }

        return $hours->isEmpty() ? null : round($hours->avg(), 1);
    }

    /**
     * The newest items still waiting on the barangay, across all four transaction types.
     *
     * @return Collection<int, object{kind:string,label:string,reference:string,applicant:string,summary:string,status:string,created_at:Carbon,url:string,overdue:bool}>
     */
    public static function queue(int $barangayId, int $limit = 8, bool $oldestFirst = false, bool $overdueOnly = false): Collection
    {
        $rows = collect();

        foreach (self::TYPES as $key => [$model, $routePrefix, $label]) {
            $query = $model::query()->with('user:id,name,avatar_path')->where('barangay_id', $barangayId)->whereIn('status', self::OPEN[$key]);
            if ($overdueOnly) {
                $query->where('status', 'pending')->where('created_at', '<=', now()->subDays(self::ATTENTION_DAYS));
            }

            $query->orderBy('created_at', $oldestFirst ? 'asc' : 'desc')->limit($limit)->get()->each(function ($record) use ($rows, $key, $routePrefix, $label) {
                $rows->push((object) [
                    'kind' => $key,
                    'label' => $key === 'service' ? ServiceCatalog::label($record->service_type) : $label,
                    'reference' => $record->reference_no,
                    'applicant' => $record->user?->name ?? 'Unknown resident',
                    'applicant_user' => $record->user,
                    'summary' => $record->summary(),
                    'status' => $record->status,
                    'created_at' => $record->created_at,
                    'url' => route($routePrefix.'.show', $record->id),
                    'overdue' => $record->status === 'pending' && $record->created_at->lte(now()->subDays(self::ATTENTION_DAYS)),
                ]);
            });
        }

        return $rows->sortBy('created_at', SORT_REGULAR, ! $oldestFirst)->take($limit)->values();
    }

    /** Latest audited admin actions for one barangay (or the platform when null). */
    public static function recentActivity(?int $barangayId, int $limit = 6): Collection
    {
        return self::scoped(ActivityLog::query()->with('user:id,name'), $barangayId)->latest('id')->limit($limit)->get();
    }
}
