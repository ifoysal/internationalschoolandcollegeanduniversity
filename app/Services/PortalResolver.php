<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\Route;

/**
 * Maps roles and users to portal workspaces and default dashboards.
 */
class PortalResolver
{
    public function __construct(private PortalContextService $context) {}

    /**
     * Dashboard route name for a role key, or null for the generic dashboard.
     */
    public function dashboardRouteForRole(?string $roleKey): ?string
    {
        $route = $roleKey ? config("portal.role_dashboards.{$roleKey}") : null;

        return $route && Route::has($route) ? $route : null;
    }

    /**
     * Default dashboard route for the user's current context.
     */
    public function defaultDashboardFor(User $user, ?UserRole $grant = null): string
    {
        $roleKey = $grant?->role?->key ?? $this->context->sortedGrants($user)->first()?->role?->key;

        return $this->dashboardRouteForRole($roleKey) ?? 'dashboard';
    }

    /**
     * Portal key ('admin', 'self', …) that owns the given role, if any.
     */
    public function portalForRole(?string $roleKey): ?string
    {
        if (! $roleKey) {
            return null;
        }

        foreach (config('portal.portals', []) as $key => $portal) {
            if (in_array($roleKey, $portal['roles'] ?? [], true)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Portal keys the user may enter, based on active grants.
     *
     * @return array<int, string>
     */
    public function availablePortals(User $user): array
    {
        $keys = [];

        foreach ($this->context->sortedGrants($user) as $grant) {
            $portal = $this->portalForRole($grant->role->key);
            if ($portal !== null) {
                $keys[$portal] = true;
            }
        }

        return array_keys($keys);
    }
}
