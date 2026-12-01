<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Resolves portal navigation menus from config/portal.php.
 *
 * Every item is filtered by the user's actual permissions and by route
 * existence — a hidden menu item is never the security boundary; routes
 * enforce `permission:` middleware independently.
 */
class PortalNavigation
{
    /**
     * Visible menu groups for a portal, for the given user.
     *
     * @return array<int, array{key: string, items: array<int, array>}>
     */
    public static function menu(string $portalKey, User $user): array
    {
        $portal = config("portal.portals.{$portalKey}");

        if (! $portal) {
            return [];
        }

        $groups = [];
        $badges = NavBadges::forUser($user);

        foreach ($portal['menu'] ?? [] as $group) {
            $items = [];

            foreach ($group['items'] ?? [] as $item) {
                $resolved = self::resolveItem($item, $user, $badges);
                if ($resolved !== null) {
                    $items[] = $resolved;
                }
            }

            if ($items !== []) {
                $groups[] = ['key' => $group['key'] ?? null, 'items' => $items];
            }
        }

        return $groups;
    }

    /**
     * @return array{label: string, route: string, icon: ?string, active: bool, children: array}|null
     */
    private static function resolveItem(array $item, User $user, array $badges = []): ?array
    {
        $route = $item['route'] ?? null;

        if (! $route || ! Route::has($route)) {
            return null;
        }

        if (! self::allowed($item['permission'] ?? null, $user)) {
            return null;
        }

        $children = [];
        foreach ($item['children'] ?? [] as $child) {
            $resolved = self::resolveItem($child, $user, $badges);
            if ($resolved !== null) {
                $children[] = $resolved;
            }
        }

        return [
            'label' => __($item['label']),
            'route' => $route,
            'icon' => $item['icon'] ?? null,
            'match' => (array) ($item['match'] ?? $route),
            'active' => self::isActive((array) ($item['match'] ?? $route), $children),
            'children' => $children,
            'badge' => $badges[$route] ?? null,
        ];
    }

    private static function allowed(?string $permission, User $user): bool
    {
        if (! $permission) {
            return true;
        }

        foreach (explode(',', $permission) as $key) {
            if ($user->hasPermission(trim($key))) {
                return true;
            }
        }

        return false;
    }

    private static function isActive(array $patterns, array $children): bool
    {
        if (request()->routeIs($patterns)) {
            return true;
        }

        foreach ($children as $child) {
            if ($child['active']) {
                return true;
            }
        }

        return false;
    }
}
