<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\CoordinationRequest;
use App\Models\HealthAppointment;
use App\Models\Project;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Live" notifications: red numbers on the sidebar, plus a small pop-up while a page is open.
 *
 * How it works:
 *  - When something happens (a request is submitted, a status changes, an announcement is published...)
 *    a row is stored for each user who should know about it, tagged with a `section` = the sidebar item.
 *  - Every page asks /notifications/summary every ~20 seconds (see partials/live-notifications) and
 *    redraws the numbers, so no websockets or paid services are needed (works on free hosting).
 *  - Opening the section (or the exact record) marks its notifications as read, which clears the number.
 *
 * Each row belongs to one user and is queried only by that user's id, so notifications never cross
 * accounts or barangays: the audience is always worked out on the server from the record's barangay.
 */
class Notifier
{
    /** While true nothing is stored (used by the demo seeder so demo data does not start with hundreds of alerts). */
    public static bool $muted = false;

    /** Opening one of these pages clears the matching sidebar number. path => section */
    public const LANDING = [
        'resident/transactions' => 'transactions',
        'resident/activities' => 'activities',
        'resident/announcements' => 'announcements',
        'resident/infrastructure' => 'infrastructure',
        'resident/feedback' => 'feedback',
        'resident/profile' => 'profile',
        'admin/residents' => 'residents',
        'admin/reports' => 'reports',
        'admin/services' => 'services',
        'admin/blotter' => 'blotter',
        'admin/appointments' => 'appointments',
        'admin/feedback' => 'feedback',
        'admin/activities' => 'activities',
        'admin/announcements' => 'announcements',
        'admin/infrastructure' => 'infrastructure',
        'admin/inter-barangay' => 'inter-barangay',
        'superadmin/residents' => 'residents',
        'superadmin/content' => 'content',
    ];

    /** model => [admin section, admin route name, resident route name, label] */
    private const TRANSACTIONS = [
        ServiceRequest::class => ['services', 'admin.services.show', 'resident.service-requests.show', 'service request'],
        BlotterReport::class => ['blotter', 'admin.blotter.show', 'resident.blotter.show', 'blotter report'],
        HealthAppointment::class => ['appointments', 'admin.appointments.show', 'resident.health.show', 'health appointment'],
        CommunityReport::class => ['reports', 'admin.reports.show', 'resident.reports.show', 'community report'],
    ];

    public static function muted(callable $callback): mixed
    {
        $before = self::$muted;
        self::$muted = true;

        try {
            return $callback();
        } finally {
            self::$muted = $before;
        }
    }

    // ------------------------------------------------------------------ storing

    /**
     * @param  iterable<int|User>  $users  who gets it (ids or users); duplicates and $except are dropped
     */
    public static function send(iterable $users, string $section, string $title, ?string $body = null, ?string $url = null, ?int $barangayId = null, ?int $except = null): void
    {
        if (self::$muted) {
            return;
        }

        $ids = [];
        foreach ($users as $user) {
            $id = $user instanceof Model ? (int) $user->getKey() : (int) $user;
            if ($id > 0 && $id !== $except) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return;
        }

        $now = now();
        $rows = array_map(fn (int $id) => [
            'user_id' => $id,
            'barangay_id' => $barangayId,
            'section' => $section,
            'title' => Str::limit(trim($title), 150, '...'),
            'body' => $body === null || $body === '' ? null : Str::limit(trim($body), 240, '...'),
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values($ids));

        foreach (array_chunk($rows, 500) as $chunk) {
            UserNotification::query()->insert($chunk);
        }
    }

    // ------------------------------------------------------------------ audiences (always derived on the server)

    /** @return \Illuminate\Support\Collection<int, int> */
    public static function residentsOf(int $barangayId)
    {
        return User::query()->whereIn('role', User::RESIDENT_ROLES)->where('barangay_id', $barangayId)
            ->where('is_active', true)->pluck('id');
    }

    /** @return \Illuminate\Support\Collection<int, int> */
    public static function adminsOf(int $barangayId)
    {
        return User::query()->where('role', User::ROLE_ADMIN)->where('barangay_id', $barangayId)
            ->where('is_active', true)->where('is_approved', true)->pluck('id');
    }

    /** @return \Illuminate\Support\Collection<int, int> */
    public static function superAdmins()
    {
        return User::query()->where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->pluck('id');
    }

    // ------------------------------------------------------------------ events

    /** A resident submitted a service request / blotter / appointment / report: tell the barangay admins. */
    public static function transactionSubmitted(Model $record, User $resident): void
    {
        [$section, $adminRoute, , $label] = self::TRANSACTIONS[$record::class];

        self::send(
            self::adminsOf((int) $record->barangay_id), $section,
            'New '.$label.' from '.$resident->name,
            $record->reference_no.' - '.$record->summary(),
            route($adminRoute, $record->id, false), (int) $record->barangay_id,
        );
    }

    /** An admin changed the status of a resident's record: tell the resident. */
    public static function transactionUpdated(Model $record, string $to, User $actor): void
    {
        [, , $residentRoute, $label] = self::TRANSACTIONS[$record::class];

        self::send(
            [$record->user_id], 'transactions',
            'Your '.$label.' is now '.$record->statusLabel(),
            $record->reference_no.($record->admin_remarks ? ' - '.$record->admin_remarks : ''),
            route($residentRoute, $record->reference_no, false), (int) $record->barangay_id, $actor->id,
        );
    }

    /** An announcement, activity or project became visible to residents. */
    public static function contentPublished(Model $record): void
    {
        [$section, $label, $route] = match (true) {
            $record instanceof Announcement => ['announcements', 'New announcement', 'resident.announcements.show'],
            $record instanceof Activity => ['activities', 'New activity', 'resident.activities.show'],
            $record instanceof Project => ['infrastructure', 'New infrastructure project', 'resident.infrastructure.show'],
            default => [null, null, null],
        };
        if ($section === null) {
            return;
        }

        self::send(self::residentsOf((int) $record->barangay_id), $section, $label, $record->title, route($route, $record->id, false), (int) $record->barangay_id);
    }

    /** Someone posted to the Freedom Wall: the barangay admins see it under Feedback. */
    public static function wallPostCreated(Model $post, User $author): void
    {
        self::send(
            self::adminsOf((int) $post->barangay_id), 'feedback',
            'New '.strtolower($post->typeLabel()).' on the Freedom Wall',
            Str::limit($post->message, 120), route('admin.feedback.show', $post->id, false), (int) $post->barangay_id,
        );
    }

    // ------------------------------------------------------------------ reading

    /**
     * Number shown on each sidebar item: section => count.
     * Inter-Barangay uses the live "waiting for your reply" count instead of stored rows.
     */
    public static function badges(User $user): array
    {
        $counts = UserNotification::query()->where('user_id', $user->id)->whereNull('read_at')
            ->select('section', DB::raw('count(*) as total'))->groupBy('section')
            ->pluck('total', 'section')->map(fn ($n) => (int) $n)->all();

        unset($counts['inter-barangay']);

        if ($user->isAdmin() && $user->barangay_id) {
            $waiting = CoordinationRequest::query()->needingReply((int) $user->barangay_id)->count();
            if ($waiting > 0) {
                $counts['inter-barangay'] = $waiting;
            }
        }

        return $counts;
    }

    /** Newest unread items after $afterId, for the pop-up. */
    public static function latestAfter(User $user, int $afterId, int $limit = 5): array
    {
        return UserNotification::query()->where('user_id', $user->id)->whereNull('read_at')
            ->where('id', '>', $afterId)->orderBy('id')->limit($limit)
            ->get(['id', 'section', 'title', 'body', 'url'])->map(fn ($n) => $n->only(['id', 'section', 'title', 'body', 'url']))->all();
    }

    public static function lastId(User $user): int
    {
        return (int) UserNotification::query()->where('user_id', $user->id)->max('id');
    }

    /** The user opened a page: clear what that page (or exact record) was about. */
    public static function markSeen(User $user, string $path): void
    {
        $section = self::LANDING[trim($path, '/')] ?? null;

        UserNotification::query()->where('user_id', $user->id)->whereNull('read_at')
            ->where(function ($q) use ($path, $section) {
                $q->where('url', '/'.trim($path, '/'));
                if ($section !== null) {
                    $q->orWhere('section', $section);
                }
            })
            ->update(['read_at' => now()]);
    }
}
