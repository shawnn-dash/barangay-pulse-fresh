<?php

namespace App\Models\Concerns;

use App\Support\Notifier;

use Illuminate\Database\Eloquent\Builder;

/**
 * Draft -> published -> archived lifecycle shared by announcements, activities and projects.
 * `status` is never mass-assignable; it changes only through these methods.
 */
trait HasPublication
{
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function publishNow(): void
    {
        $this->forceFill(['status' => 'published', 'published_at' => now()])->save();

        Notifier::contentPublished($this);
    }

    public function unpublish(): void
    {
        $this->forceFill(['status' => 'draft'])->save();
    }

    public function archive(): void
    {
        $this->forceFill(['status' => 'archived'])->save();
    }

    public function restoreToDraft(): void
    {
        $this->forceFill(['status' => 'draft'])->save();
    }

    public function publicationLabel(): string
    {
        return ucfirst((string) $this->status);
    }
}
