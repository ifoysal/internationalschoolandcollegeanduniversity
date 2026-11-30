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
        $departmentId = $this->resolveDepartment($user, $sessionDepartmentId, $grant?->department_id, $campusId);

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

    private function resolveDepartment(User $user, ?string $sessionDepartmentId, ?string $grantDepartmentId, ?string $campusId): ?string
    {
        $scope = app(DepartmentScopeService::class);
        $ids = $scope->departmentIdsFor($user);

        // Unrestricted: prefer the grant's department, then any valid session choice.
        if ($ids === null) {
            if ($grantDepartmentId && $this->departmentExists($grantDepartmentId)) {
                return $grantDepartmentId;
            }

            return $sessionDepartmentId && $this->departmentExists($sessionDepartmentId)
                ? $sessionDepartmentId
                : null;
        }

        if ($sessionDepartmentId && in_array($sessionDepartmentId, $ids, true)) {
            return $sessionDepartmentId;
        }

        if ($grantDepartmentId && in_array($grantDepartmentId, $ids, true)) {
            return $grantDepartmentId;
        }

        // Fall back to a department inside the active campus context.
        if ($campusId !== null) {
            $inCampus = \App\Models\Department::query()
                ->where('campus_id', $campusId)
                ->whereIn('id', $ids === [] ? ['__none__'] : $ids)
                ->value('id');

            if ($inCampus) {
                return $inCampus;
            }
        }

        return $ids[0] ?? null;
    }

    private function departmentExists(string $departmentId): bool
    {
        return \App\Models\Department::query()->whereKey($departmentId)->exists();
    }

    private function campusInInstitution(User $user, string $campusId): bool
    {
        return Campus::query()
            ->whereKey($campusId)
            ->where('institution_id', $user->institution_id)
            ->exists();
    }
}
