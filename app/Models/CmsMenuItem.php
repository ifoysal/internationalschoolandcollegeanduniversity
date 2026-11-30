<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CmsMenuItem extends UlidModel
{

    protected $table = 'cms_menu_items';

    protected $fillable = ['menu_id', 'parent_id', 'label_en', 'label_bn', 'link_type', 'route_name', 'url', 'cms_page_id', 'target', 'is_visible', 'sort_order', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean', 'sort_order' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(CmsMenu::class, 'menu_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(CmsMenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(CmsMenuItem::class, 'parent_id')->orderBy('sort_order');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'cms_page_id');
    }

    public function isCurrentlyVisible(): bool
    {
        if (! $this->is_visible) {
            return false;
        }
        $now = now();

        return (! $this->starts_at || $this->starts_at <= $now)
            && (! $this->ends_at || $this->ends_at > $now);
    }

    public function resolveUrl(): ?string
    {
        return match ($this->link_type) {
            'route' => $this->route_name && \Illuminate\Support\Facades\Route::has($this->route_name)
                ? route($this->route_name) : null,
            'url' => $this->url,
            'page' => $this->page ? route('public.pages.show', $this->page) : null,
            default => null,
        };
    }
}
