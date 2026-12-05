<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One "something new for you" entry. It belongs to exactly one user and is only ever read through
 * that user's own queries (see App\Support\Notifier), so nobody can see someone else's.
 */
#[Fillable(['section', 'title', 'body', 'url'])]
class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
