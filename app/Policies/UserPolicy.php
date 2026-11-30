<?php

namespace App\Policies;

use App\Models\User;
use App\Services\CampusScopeService;

class UserPolicy
{
    public function __construct(private CampusScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermission('users.view')
            && $this->sameInstitution($user, $target)
            && $this->manageableBy($user, $target);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create') && $user->institution_id !== null;
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('users.update')
            && $this->sameInstitution($user, $target)
            && ! $target->is($user)
            && $this->manageableBy($user, $target);
    }

    public function suspend(User $user, User $target): bool
    {
        return $user->hasPermission('users.suspend')
            && $this->sameInstitution($user, $target)
            && ! $target->is($user)
            && $this->manageableBy($user, $target);
    }

    public function manage(User $user, User $target): bool
    {
        return $user->hasPermission('users.manage')
            && $this->sameInstitution($user, $target)
            && $this->manageableBy($user, $target);
    }

    private function sameInstitution(User $actor, User $target): bool
    {
        return $actor->institution_id !== null
            && $actor->institution_id === $target->institution_id;
    }

    /**
     * Campus-scoped admins may only manage users who share at least one
     * authorized campus. Institution-wide admins are unrestricted.
     */
    private function manageableBy(User $actor, User $target): bool
    {
        if ($this->scope->isUnrestricted($actor)) {
            return true;
        }

        $actorCampuses = $this->scope->campusIdsFor($actor) ?? [];
        if ($actorCampuses === []) {
            return false;
        }

        $targetCampuses = $target->campusAssignments()->pluck('campus_id')
            ->merge($target->userRoles()->whereNotNull('campus_id')->pluck('campus_id'))
            ->unique()
            ->all();

        // Users with no campus ties are institution-level records;
        // only unrestricted admins may manage them.
        return $targetCampuses !== []
            && count(array_intersect($actorCampuses, $targetCampuses)) > 0;
    }
}
