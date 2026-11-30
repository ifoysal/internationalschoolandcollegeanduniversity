<?php

namespace App\Policies;

use App\Models\Campus;
use App\Models\User;
use App\Services\CampusScopeService;

class CampusPolicy
{
    public function __construct(private CampusScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('campus.view');
    }

    public function view(User $user, Campus $campus): bool
    {
        return $user->hasPermission('campus.view')
            && $this->scope->canAccess($user, $campus->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('campus.create');
    }

    public function update(User $user, Campus $campus): bool
    {
        return $user->hasPermission('campus.update')
            && $this->scope->canAccess($user, $campus->id);
    }

    public function manage(User $user, Campus $campus): bool
    {
        return $user->hasPermission('campus.manage')
            && $this->scope->canAccess($user, $campus->id);
    }
}
