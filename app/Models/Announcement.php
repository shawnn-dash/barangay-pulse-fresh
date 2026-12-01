<?php

namespace App\Models;

use App\Models\Concerns\HasBanner;
use App\Models\Concerns\HasPublication;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasBanner, HasFactory, HasPublication;

    public const MEDIA_TYPE = 'announcements';

    public const CATEGORIES = ['Advisory', 'Health', 'Community', 'Environment', 'Infrastructure', 'Public Safety', 'Education'];

    // Barangay, author, status and banner are set by the server, never from the request.
    protected $fillable = ['title', 'body', 'category', 'audience_purok', 'is_urgent'];

    protected function casts(): array
    {
        return ['is_urgent' => 'boolean', 'published_at' => 'datetime'];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** What a resident / youth member of this barangay may see: published, and addressed to them. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->published()
            ->where('barangay_id', $user->barangay_id)
            ->where(fn ($q) => $q->whereNull('audience_purok')->when($user->purok, fn ($w) => $w->orWhere('audience_purok', $user->purok)));
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->audience_purok === null || $this->audience_purok === $user->purok;
    }

    public function excerpt(int $limit = 140): string
    {
        return Str::limit(strip_tags($this->body), $limit);
    }
}
