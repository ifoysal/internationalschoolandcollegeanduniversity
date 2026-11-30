<?php

namespace App\Services;

use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use Illuminate\Support\Collection;

/**
 * Resolves CMS-driven public menus. Returns null when no active menu
 * exists for the location so callers can fall back to the static
 * PublicNavigation defaults.
 */
class PublicMenu
{
    /**
     * @return Collection<int, array{label: string, url: ?string, target: string, children: Collection}>|null
     */
    public static function forLocation(string $location): ?Collection
    {
        $menu = CmsMenu::where('location', $location)
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->whereNull('parent_id')->orderBy('sort_order'),
                    'items.children' => fn ($q) => $q->orderBy('sort_order')])
            ->first();

        if (! $menu) {
            return null;
        }

        $items = $menu->items
            ->filter->isCurrentlyVisible()
            ->map(fn (CmsMenuItem $item) => [
                'label' => self::label($item),
                'url' => $item->resolveUrl(),
                'target' => $item->target,
                'children' => $item->children
                    ->filter->isCurrentlyVisible()
                    ->map(fn (CmsMenuItem $c) => [
                        'label' => self::label($c),
                        'url' => $c->resolveUrl(),
                        'target' => $c->target,
                    ])
                    ->values(),
            ])
            ->filter(fn (array $i) => $i['url'] !== null || $i['children']->isNotEmpty())
            ->values();

        return $items->isEmpty() ? null : $items;
    }

    private static function label(CmsMenuItem $item): string
    {
        if (app()->getLocale() === 'bn' && $item->label_bn) {
            return $item->label_bn;
        }

        return $item->label_en;
    }
}
