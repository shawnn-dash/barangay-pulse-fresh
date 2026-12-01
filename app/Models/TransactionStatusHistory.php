<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One row per status change of any transaction. Written only through IsTransaction::recordStatus(). */
class TransactionStatusHistory extends Model
{
    protected $fillable = [];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function transaction(): MorphTo
    {
        return $this->morphTo();
    }
}
