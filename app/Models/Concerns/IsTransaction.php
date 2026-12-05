<?php

namespace App\Models\Concerns;

use App\Support\Notifier;

use App\Models\Barangay;
use App\Models\TransactionStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Behaviour shared by every resident transaction (service request, blotter report,
 * health appointment, community report).
 *
 * The using model must define: STATUSES, TRANSITIONS, CANCELLABLE, REMARKS_REQUIRED, KIND_LABEL
 * and a summary() method. Status, reference number, owner and barangay are NEVER mass-assignable:
 * they are set only by trusted server code.
 */
trait IsTransaction
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusHistory(): MorphMany
    {
        return $this->morphMany(TransactionStatusHistory::class, 'transaction')->latest('id');
    }

    /** Statuses an admin may move this record to from its current status. */
    public function nextStatuses(): array
    {
        return static::TRANSITIONS[$this->status] ?? [];
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, $this->nextStatuses(), true);
    }

    /** The resident may edit the details only while nothing has happened yet. */
    public function isEditable(): bool
    {
        return $this->status === 'pending';
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, static::CANCELLABLE, true);
    }

    public function statusLabel(): string
    {
        return self::labelFor($this->status);
    }

    public static function labelFor(?string $status): string
    {
        return ucwords(str_replace('_', ' ', (string) $status));
    }

    /** Unique, unguessable reference such as IND-26-7KQ3ZX. */
    public static function newReference(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid misreading

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = $prefix.'-'.now()->format('y').'-'.$code;
        } while (static::query()->where('reference_no', $reference)->exists());

        return $reference;
    }

    public function recordStatus(?string $from, string $to, ?string $remarks, ?User $actor): void
    {
        $entry = new TransactionStatusHistory;
        $entry->forceFill([
            'from_status' => $from,
            'to_status' => $to,
            'remarks' => $remarks,
            'actor_id' => $actor?->id,
        ]);

        $this->statusHistory()->save($entry);
    }

    /**
     * An admin moves the record to a new status. The caller has already checked that the
     * transition is allowed and validated $extra. Always run inside a DB transaction.
     */
    public function applyTransition(string $to, ?string $remarks, User $admin, array $extra = []): void
    {
        $from = $this->status;

        $this->status = $to;
        if ($remarks !== null && $remarks !== '') {
            $this->admin_remarks = $remarks;
        }
        foreach ($extra as $column => $value) {
            $this->setAttribute($column, $value);
        }
        $this->handled_by = $admin->id;
        $this->handled_at = now();
        $this->save();

        $this->recordStatus($from, $to, $remarks, $admin);

        Notifier::transactionUpdated($this, $to, $admin);
    }

    /** The owner cancels their own request. */
    public function cancelBy(User $resident): void
    {
        $from = $this->status;

        $this->status = 'cancelled';
        $this->save();

        $this->recordStatus($from, 'cancelled', 'Cancelled by resident.', $resident);
    }
}
