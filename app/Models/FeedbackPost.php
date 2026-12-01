<?php

namespace App\Models;

use Database\Factories\FeedbackPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeedbackPost extends Model
{
    /** @use HasFactory<FeedbackPostFactory> */
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'feedback' => 'Feedback',
        'suggestion' => 'Suggestion',
        'concern' => 'Concern',
        'appreciation' => 'Appreciation',
    ];

    /** Types that are tracked until somebody answers them. */
    public const TRACKED = ['concern', 'suggestion'];

    public const STATUSES = ['open', 'in_review', 'resolved'];

    // Owner, barangay, moderation and status are never taken from the request.
    protected $fillable = ['type', 'message', 'rating', 'is_anonymous'];

    protected function casts(): array
    {
        return ['is_anonymous' => 'boolean', 'is_hidden' => 'boolean', 'rating' => 'integer'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(FeedbackReply::class)->oldest('id');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'feedback_likes')->withTimestamps();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(FeedbackReport::class);
    }

    public function openReports(): HasMany
    {
        return $this->reports()->whereNull('resolved_at');
    }

    public function scopeOnWall(Builder $query, User $user): Builder
    {
        return $query->where('barangay_id', $user->barangay_id)->where('is_hidden', false);
    }

    public function isTracked(): bool
    {
        return in_array($this->type, self::TRACKED, true);
    }

    /** The author may edit until the barangay has replied, resolved or hidden it. */
    public function isEditable(): bool
    {
        return ! $this->is_hidden && $this->status !== 'resolved' && ! $this->replies()->exists();
    }

    /**
     * How the author appears to $viewer: other residents never see who wrote an anonymous post;
     * barangay admins always do (accountability); the author sees their own name.
     */
    public function authorLabel(User $viewer): string
    {
        if ($this->is_anonymous && ! $viewer->isAdmin() && ! $viewer->isSuperAdmin() && $viewer->id !== $this->user_id) {
            return 'Anonymous resident';
        }

        $name = $this->author?->name ?? 'Resident';

        return $this->is_anonymous ? $name.' (anonymous to others)' : $name;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
