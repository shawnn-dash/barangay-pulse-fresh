<?php

namespace App\Models\Concerns;

/** Optional banner image, kept on the private disk and shown through an authorised route only. */
trait HasBanner
{
    public function hasBanner(): bool
    {
        return (bool) $this->banner_path;
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_path ? route('media.show', [static::MEDIA_TYPE, $this->id]) : null;
    }
}
