<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A resident's sign-up for an activity. Created only by the server (never mass-assigned). */
class ActivityRegistration extends Model
{
    public const ACTIVE = ['registered', 'attended', 'absent'];

    public const STATUSES = ['registered', 'cancelled', 'attended', 'absent'];

    protected $fillable = [];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = 'EVT-'.now()->format('y').'-'.$code;
        } while (static::query()->where('reference_no', $reference)->exists());

        return $reference;
    }
}
