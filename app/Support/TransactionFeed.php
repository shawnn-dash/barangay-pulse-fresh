<?php

namespace App\Support;

use App\Models\ActivityRegistration;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\HealthAppointment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One combined, paginatable list of everything a resident has submitted, built as a single
 * UNION query over the four transaction tables. Always limited to the given resident.
 */
class TransactionFeed
{
    /** kind => [route-name suffix, display label, model] */
    public const KINDS = [
        'service' => ['service-requests', 'Service Request', ServiceRequest::class],
        'blotter' => ['blotter', 'Blotter Report', BlotterReport::class],
        'health' => ['health', 'Health Appointment', HealthAppointment::class],
        'report' => ['reports', 'Community Report', CommunityReport::class],
        'event' => ['activities', 'Event Registration', ActivityRegistration::class],
    ];

    public static function forResident(User $user, ?string $kind = null): Builder
    {
        $columns = [
            'service' => "id, reference_no, 'service' as kind, service_type as subtype, purpose as summary, status, created_at, updated_at",
            'blotter' => "id, reference_no, 'blotter' as kind, incident_type as subtype, location as summary, status, created_at, updated_at",
            'health' => "id, reference_no, 'health' as kind, service_type as subtype, preferred_date as summary, status, created_at, updated_at",
            'report' => "id, reference_no, 'report' as kind, category as subtype, title as summary, status, created_at, updated_at",
            // An event row links to the ACTIVITY page, so its id column carries the activity id.
            'event' => "activity_registrations.activity_id as id, activity_registrations.reference_no, 'event' as kind, 'event' as subtype, activities.title as summary, activity_registrations.status, activity_registrations.created_at, activity_registrations.updated_at",
        ];

        $union = null;

        foreach (self::KINDS as $key => [, , $model]) {
            if ($kind !== null && $kind !== $key) {
                continue;
            }

            $query = $key === 'event'
                ? $model::query()->join('activities', 'activities.id', '=', 'activity_registrations.activity_id')
                    ->where('activity_registrations.user_id', $user->id)->selectRaw($columns[$key])
                : $model::query()->where('user_id', $user->id)->selectRaw($columns[$key]);
            $union = $union ? $union->unionAll($query) : $query;
        }

        return DB::query()->fromSub($union, 'transactions');
    }

    /** The value for the route parameter: the activity id for events, the reference number otherwise. */
    public static function linkParam(object $row): string|int
    {
        return $row->kind === 'event' ? $row->id : $row->reference_no;
    }

    public static function routeName(string $kind): string
    {
        return 'resident.'.self::KINDS[$kind][0].'.show';
    }

    /** Human label of a feed row, e.g. "Certificate of Indigency" or "Blotter Report". */
    public static function label(object $row): string
    {
        return $row->kind === 'service' ? ServiceCatalog::label($row->subtype) : self::KINDS[$row->kind][1];
    }
}
