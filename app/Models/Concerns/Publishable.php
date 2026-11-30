<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Publishable
{
    /**
     * Records visible to the public: published status within the
     * published_at/expires_at window.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isLive(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at <= now()
            && ($this->expires_at === null || $this->expires_at > now());
    }
}
