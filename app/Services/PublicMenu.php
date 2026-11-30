<?php

namespace App\Services;

use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Resolves CMS-driven public menus. Returns null when no active menu
 * exists for the location so callers can fall back to the static
 * PublicNavigation defaults.
 *
 * Resolved menus are cached for 5 minutes per locale; call flush()
 * after any menu/item write so admin changes appear immediately.
 */
class PublicMenu
{
    private const LOCATIONS = ['header', 'footer', 'utility', 'mobile'];
    private const LOCALES = ['en', 'bn'];
    private const TTL = 300;

    /**
     * @return Collection<int, array{label: string, url: ?string, target: string, children: array<int, array{label: string, url: ?string, target: string}>}>|null
     */
    public static function forLocation(string $location): ?Collection
    {
        $locale = app()->getLocale();
        $institutionId = self::institutionId();
        $key = "public.menu.{$location}.{$locale}.{$institutionId}";

        $cached = Cache::remember(
            $key,
            self::TTL,
            fn () => self::resolve($location, $locale)?->toArray() ?? false
        );

        if ($cached === false) {
            return null;
        }

        if (! is_array($cached)) {
            Cache::forget($key);

            return self::forLocation($location);
        }

        return self::hydrate($cached);
    }

    public static function flush(): void
    {
        $institutionIds = \App\Models\Institution::query()->pluck('id')
            ->push(self::institutionId() ?? 'none')
            ->push('none')
            ->unique();

        foreach (self::LOCATIONS as $location) {
            foreach (self::LOCALES as $locale) {
                foreach ($institutionIds as $institutionId) {
                    Cache::forget("public.menu.{$location}.{$locale}.{$institutionId}");
                }
            }
        }
    }

    private static function institutionId(): ?string
    {
        return \App\Models\Institution::first()?->id;
    }

    private static function resolve(string $location, string $locale): ?Collection
    {
        $institutionId = self::institutionId();

        $menu = CmsMenu::where('location', $location)
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('institution_id', $institutionId)->orWhereNull('institution_id'))
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->with(['items' => fn ($q) => $q->whereNull('parent_id')->orderBy('sort_order'),
                    'items.children' => fn ($q) => $q->orderBy('sort_order')])
            ->first();

        if (! $menu) {
            return null;
        }

        $items = $menu->items
            ->filter->isCurrentlyVisible()
            ->map(fn (CmsMenuItem $item) => [
                'label' => self::label($item, $locale),
                'url' => $item->resolveUrl(),
                'target' => $item->target,
                'children' => $item->children
                    ->filter->isCurrentlyVisible()
                    ->map(fn (CmsMenuItem $c) => [
                        'label' => self::label($c, $locale),
                        'url' => $c->resolveUrl(),
                        'target' => $c->target,
                    ])
                    ->unique(fn (array $c) => mb_strtolower($c['label']))
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $i) => $i['url'] !== null || $i['children'] !== [])
            ->unique(fn (array $i) => mb_strtolower($i['label']))
            ->values();

        return $items->isEmpty() ? null : $items;
    }

    /**
     * @param  array<int, array{label: string, url: ?string, target: string, children: array<int, array{label: string, url: ?string, target: string}>}>  $items
     * @return Collection<int, array{label: string, url: ?string, target: string, children: Collection}>
     */
    private static function hydrate(array $items): Collection
    {
        return new Collection(array_map(fn (array $item) => [
            'label' => $item['label'],
            'url' => $item['url'],
            'target' => $item['target'],
            'children' => new Collection($item['children']),
        ], $items));
    }

    private static function label(CmsMenuItem $item, string $locale): string
    {
        if ($locale === 'bn' && $item->label_bn) {
            return $item->label_bn;
        }

        return $item->label_en;
    }
}
