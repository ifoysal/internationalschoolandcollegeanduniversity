<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves which departments a user may access.
 *
 * Rules:
 * - Institution-wide admins (unscoped super_admin/institution_admin) → null.
 * - Users with explicit department grants/assignments → those departments.
 * - Users with campus scope but no department grants → all departments
 *   inside their authorized campuses (department scope inherits campus scope).
 * - Users with neither → empty (no department access).
 */
class DepartmentScopeService
{
    private const UNRESTRICTED_ROLES = ['super_admin', 'institution_admin'];

    /**
     * @return array<int, string>|null Null means unrestricted.
     */
    public function departmentIdsFor(User $user): ?array
    {
        $grants = $user->activeGrants();

        if ($grants->contains(fn ($ur) => in_array($ur->role->key, self::UNRESTRICTED_ROLES, true) && $ur->campus_id === null && $ur->department_id === null)) {
            return null;
        }

        // Explicit department scope from active role grants.
        $fromRoles = $grants
            ->filter(fn ($ur) => $ur->department_id !== null)
            ->pluck('department_id')
            ->all();

        // Explicit department assignments (dated).
        $user->loadMissing('departmentAssignments');
        $fromAssignments = $user->departmentAssignments
            ->filter(fn ($a) => $a->isActive())
            ->pluck('department_id')
            ->all();

        $explicit = array_values(array_unique(array_merge($fromRoles, $fromAssignments)));

        if ($explicit !== []) {
            return $explicit;
        }

        // No explicit department scope: inherit the user's campus scope —
        // all departments inside authorized campuses.
        $campusIds = app(CampusScopeService::class)->campusIdsFor($user);

        if ($campusIds === null) {
            return null;
        }

        if ($campusIds === []) {
            return [];
        }

        return Department::query()
            ->whereIn('campus_id', $campusIds)
            ->pluck('id')
            ->all();
    }

    public function isUnrestricted(User $user): bool
    {
        return $this->departmentIdsFor($user) === null;
    }

    public function canAccess(User $user, ?string $departmentId): bool
    {
        if ($departmentId === null) {
            return $this->isUnrestricted($user);
        }

        $ids = $this->departmentIdsFor($user);

        return $ids === null || in_array($departmentId, $ids, true);
    }

    public function applyTo(Builder $query, User $user): Builder
    {
        $ids = $this->departmentIdsFor($user);

        if ($ids !== null) {
            $query->whereIn('id', $ids === [] ? ['__none__'] : $ids);
        }

        return $query;
    }
}
