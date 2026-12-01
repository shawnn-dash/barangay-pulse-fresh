<?php

namespace App\Models;

use App\Models\Concerns\HasBanner;
use App\Models\Concerns\HasPublication;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasBanner, HasFactory, HasPublication;

    public const MEDIA_TYPE = 'activities';

    public const CATEGORIES = ['Sports', 'Community Service', 'Health Mission', 'Workshop', 'Cultural', 'Livelihood', 'Youth Program', 'Other'];

    public const PARTICIPATION = ['open' => 'Open for everyone', 'youth' => 'Youth / SK members only'];

    protected $fillable = ['title', 'category', 'participation', 'starts_at', 'ends_at', 'venue', 'description', 'capacity'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ActivityRegistration::class);
    }

    /** Registrations that occupy a place (a cancelled one frees it). */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->whereIn('status', ActivityRegistration::ACTIVE);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->published()
            ->where('barangay_id', $user->barangay_id)
            ->when(! $user->isYouth(), fn ($q) => $q->where('participation', 'open'));
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->participation === 'open' || $user->isYouth();
    }

    public function takenCount(): int
    {
        return $this->attributes['taken_count'] ?? $this->activeRegistrations()->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->takenCount() >= $this->capacity;
    }

    public function spotsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->takenCount());
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->lte(now());
    }

    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->lt(now());
    }

    /** Residents can sign up until the event starts, while there is room and it has not been cancelled. */
    public function registrationOpen(): bool
    {
        return $this->isPublished() && ! $this->isCancelled() && ! $this->hasStarted() && ! $this->isFull();
    }

    public function excerpt(int $limit = 130): string
    {
        return Str::limit(strip_tags($this->description), $limit);
    }
}
