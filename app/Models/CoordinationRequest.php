<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A request from one barangay to another (information, resources, joint activity, assistance).
 *
 * Ownership columns (from/to barangay, creator, status, responder) are NOT mass-assignable and
 * are only ever set by the controller from the signed-in admin, never from request input.
 */
class CoordinationRequest extends Model
{
    public const TYPES = [
        'information' => 'Information Request',
        'resource' => 'Resource Sharing',
        'joint_activity' => 'Joint Activity',
        'assistance' => 'Assistance / Emergency',
    ];

    public const PRIORITIES = ['normal' => 'Normal', 'urgent' => 'Urgent'];

    public const STATUSES = ['pending', 'accepted', 'declined', 'completed', 'cancelled'];

    /** Statuses in which the conversation is still going. */
    public const OPEN = ['pending', 'accepted'];

    /**
     * action => [allowed current statuses, who may do it (receiver|sender|either), new status, thread line].
     */
    public const ACTIONS = [
        'accept' => [['pending'], 'receiver', 'accepted', 'accepted this request'],
        'decline' => [['pending'], 'receiver', 'declined', 'declined this request'],
        'complete' => [['accepted'], 'either', 'completed', 'marked this request as completed'],
        'cancel' => [['pending', 'accepted'], 'sender', 'cancelled', 'cancelled this request'],
    ];

    protected $fillable = ['type', 'priority', 'subject', 'body'];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        do {
            $reference = 'CRD-'.now()->format('y').'-'.Str::upper(Str::random(6));
        } while (static::where('reference_no', $reference)->exists());

        return $reference;
    }

    // ---------- relations ----------

    public function fromBarangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'from_barangay_id');
    }

    public function toBarangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'to_barangay_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CoordinationMessage::class)->orderBy('id');
    }

    // ---------- scopes ----------

    /** Requests this barangay sent or received. Everything else is invisible to it. */
    public function scopeInvolving(Builder $query, int $barangayId): Builder
    {
        return $query->where(fn ($q) => $q->where('from_barangay_id', $barangayId)->orWhere('to_barangay_id', $barangayId));
    }

    /** Open threads where the last word was NOT this barangay's, so it owes a reply or a decision. */
    public function scopeNeedingReply(Builder $query, int $barangayId): Builder
    {
        return $query->involving($barangayId)
            ->whereIn('status', self::OPEN)
            ->where(fn ($q) => $q->whereNull('last_message_barangay_id')->orWhere('last_message_barangay_id', '!=', $barangayId));
    }

    // ---------- rules ----------

    public function isSender(int $barangayId): bool
    {
        return $this->from_barangay_id === $barangayId;
    }

    public function isReceiver(int $barangayId): bool
    {
        return $this->to_barangay_id === $barangayId;
    }

    public function involves(int $barangayId): bool
    {
        return $this->isSender($barangayId) || $this->isReceiver($barangayId);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** The other barangay in the conversation, from the point of view of $barangayId. */
    public function counterpart(int $barangayId): Barangay
    {
        return $this->isSender($barangayId) ? $this->toBarangay : $this->fromBarangay;
    }

    public function needsReplyFrom(int $barangayId): bool
    {
        return $this->isOpen() && $this->last_message_barangay_id !== $barangayId;
    }

    public function allows(string $action, int $barangayId): bool
    {
        if (! isset(self::ACTIONS[$action]) || ! $this->involves($barangayId)) {
            return false;
        }

        [$from, $who] = self::ACTIONS[$action];

        $allowedWho = match ($who) {
            'receiver' => $this->isReceiver($barangayId),
            'sender' => $this->isSender($barangayId),
            default => true,
        };

        return $allowedWho && in_array($this->status, $from, true);
    }

    /** Messages may be written while the thread is open and both barangays are still active. */
    public function acceptsMessages(): bool
    {
        return $this->isOpen() && $this->fromBarangay->isActive() && $this->toBarangay->isActive();
    }
}
