<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Append-only audit trail of important administrative actions.
 * Never put passwords, tokens or other secrets in `description`.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public static function record(string $action, string $description, ?Model $subject = null, ?int $barangayId = null, ?int $actorId = null): void
    {
        (new static)->forceFill([
            'user_id' => $actorId ?? auth()->id(),
            'barangay_id' => $barangayId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 500, ''),
            'ip_address' => request()?->ip(),
        ])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }
}
