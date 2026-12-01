<?php

namespace App\Models;

use App\Models\Concerns\HasBanner;
use App\Models\Concerns\HasPublication;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasBanner, HasFactory, HasPublication;

    public const MEDIA_TYPE = 'projects';

    public const PHASES = ['planned', 'ongoing', 'completed', 'on_hold', 'cancelled'];

    public const CATEGORIES = ['Road', 'Drainage', 'Building', 'Water Supply', 'Electricity', 'Health Facility', 'School', 'Other'];

    // Phase and progress are fillable only for the "new project" form; later changes go through progress updates.
    protected $fillable = ['title', 'description', 'location', 'category', 'budget', 'fund_source', 'start_date', 'target_date', 'phase', 'progress'];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'start_date' => 'date',
            'target_date' => 'date',
            'completed_on' => 'date',
            'published_at' => 'datetime',
            'progress' => 'integer',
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

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class)->latest('id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->published()->where('barangay_id', $user->barangay_id);
    }

    public function isVisibleTo(User $user): bool
    {
        return true;
    }

    /** A completed or cancelled project is final: no more progress updates. */
    public function isFinal(): bool
    {
        return in_array($this->phase, ['completed', 'cancelled'], true);
    }

    public function isOverdue(): bool
    {
        return $this->target_date !== null && ! $this->isFinal() && $this->target_date->lt(today());
    }

    public function phaseLabel(): string
    {
        return strtoupper(str_replace('_', ' ', $this->phase));
    }

    public function excerpt(int $limit = 120): string
    {
        return Str::limit(strip_tags($this->description), $limit);
    }
}
