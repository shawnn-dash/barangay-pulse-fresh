<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line in a coordination thread: a message from an admin, or a system line for a status change. */
class CoordinationMessage extends Model
{
    // Only the text is mass-assignable; author, barangay and request are set by the controller.
    protected $fillable = ['body'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CoordinationRequest::class, 'coordination_request_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }
}
