<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves which campuses a user may access.
 *
 * Rules:
 * - super_admin / institution_admin roles with an unscoped (campus_id = null)
 *   active assignment are institution-wide → null (unrestricted).
 * - Otherwise scope = active user_roles.campus_id ∪ user_campus_assignments.
 * - Empty result = no campus access.
 */
class CampusScopeService
{
    private const UNRESTRICTED_ROLES = ['super_admin', 'institution_admin'];

    /**
     * @return array<int, string>|null Null means unrestricted (all campuses).
     */
    public function campusIdsFor(User $user): ?array
    {
        $grants = $user->activeGrants();

        if ($grants->contains(fn ($ur) => in_array($ur->role->key, self::UNRESTRICTED_ROLES, true) && $ur->campus_id === null)) {
            return null;
        }

        $fromRoles = $grants
            ->filter(fn ($ur) => $ur->campus_id !== null)
            ->pluck('campus_id')
            ->all();

        $user->loadMissing('campusAssignments');
        $fromAssignments = $user->campusAssignments->pluck('campus_id')->all();

        return array_values(array_unique(array_merge($fromRoles, $fromAssignments)));
    }

    public function isUnrestricted(User $user): bool
    {
        return $this->campusIdsFor($user) === null;
    }

    public function canAccess(User $user, ?string $campusId): bool
    {
        if ($campusId === null) {
            return $this->isUnrestricted($user);
        }

        $ids = $this->campusIdsFor($user);

        return $ids === null || in_array($campusId, $ids, true);
    }

    /**
     * Constrain a campus query to the user's scope, optionally within an institution.
     */
    public function applyTo(Builder $query, User $user, ?string $institutionId = null): Builder
    {
        if ($institutionId !== null) {
            $query->where('institution_id', $institutionId);
        }

        $ids = $this->campusIdsFor($user);

        if ($ids !== null) {
            $query->whereIn('id', $ids === [] ? ['__none__'] : $ids);
        }

        return $query;
    }

    public function accessibleCampuses(User $user)
    {
        return $this->applyTo(Campus::query(), $user)->get();
    }
}
