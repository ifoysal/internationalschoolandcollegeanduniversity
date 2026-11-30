<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Collection;

/**
 * Resolves the user's active portal context: which role grant is active,
 * which campus/department context applies, and which workspaces exist.
 *
 * Session keys: portal.user_role_id, portal.campus_id, portal.department_id.
 * Context never expands access — it only selects among grants the user
 * already holds and scopes they already have.
 */
class PortalContextService
{
    /**
     * @return array{grant: ?UserRole, role_key: ?string, campus_id: ?string, department_id: ?string}
     */
    public function resolve(User $user, ?string $sessionRoleId = null, ?string $sessionCampusId = null, ?string $sessionDepartmentId = null): array
    {
        $grants = $this->sortedGrants($user);

        $grant = $grants->firstWhere('id', $sessionRoleId) ?? $grants->first();

        $campusId = $this->resolveCampus($user, $sessionCampusId, $grant?->campus_id);
        $departmentId = $this->resolveDepartment($user, $sessionDepartmentId, $grant?->department_id);

        return [
            'grant' => $grant,
            'role_key' => $grant?->role?->key,
            'campus_id' => $campusId,
            'department_id' => $departmentId,
        ];
    }

    /**
     * Active grants sorted by configured role priority (lower = preferred).
     *
     * @return Collection<int, UserRole>
     */
    public function sortedGrants(User $user): Collection
    {
        $priority = config('portal.role_priority', []);

        return $user->activeGrants()
            ->sortBy(fn (UserRole $ur) => $priority[$ur->role->key] ?? 100)
            ->values();
    }

    private function resolveCampus(User $user, ?string $sessionCampusId, ?string $grantCampusId): ?string
    {
        $ids = app(CampusScopeService::class)->campusIdsFor($user);

        if ($ids === null) {
            // Institution-wide: session choice wins if it is a real campus
            // of the user's institution, else grant campus, else null (all).
            if ($sessionCampusId && $this->campusInInstitution($user, $sessionCampusId)) {
                return $sessionCampusId;
            }

            return $grantCampusId;
        }

        if ($sessionCampusId && in_array($sessionCampusId, $ids, true)) {
            return $sessionCampusId;
        }

        if ($grantCampusId && in_array($grantCampusId, $ids, true)) {
            return $grantCampusId;
        }

        return $ids[0] ?? null;
    }

    private function resolveDepartment(User $user, ?string $sessionDepartmentId, ?string $grantDepartmentId): ?string
    {
        // Department scope mirrors campus rules once user_department_assignments
        // and scoped user_roles.department_id are enforced; until then only
        // values already carried by active grants are honored.
        foreach ($this->sortedGrants($user) as $grant) {
            if ($grant->department_id !== null) {
                return $sessionDepartmentId ?? $grant->department_id;
            }
        }

        return $sessionDepartmentId ?? $grantDepartmentId;
    }

    private function campusInInstitution(User $user, string $campusId): bool
    {
        return Campus::query()
            ->whereKey($campusId)
            ->where('institution_id', $user->institution_id)
            ->exists();
    }
}
