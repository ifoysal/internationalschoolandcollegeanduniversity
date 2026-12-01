<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Permission-gated quick actions shared by the admin dashboard and the
 * topbar "quick actions" dropdown. Items only appear when the route
 * exists and the user holds the permission.
 */
class QuickActions
{
    /**
     * @return array<int, array{label: string, route: string, icon: string, permission: string}>
     */
    public static function for(User $user): array
    {
        $actions = [
            ['label' => 'portal.dashboard.actions.new_student', 'route' => 'admin.students.create', 'permission' => 'students.manage', 'icon' => 'mortarboard'],
            ['label' => 'portal.dashboard.actions.new_user', 'route' => 'admin.users.create', 'permission' => 'users.create', 'icon' => 'person-plus'],
            ['label' => 'portal.dashboard.actions.new_campus', 'route' => 'admin.campuses.create', 'permission' => 'campus.create', 'icon' => 'building'],
            ['label' => 'portal.dashboard.actions.new_announcement', 'route' => 'admin.announcements.create', 'permission' => 'announcements.manage', 'icon' => 'megaphone'],
        ];

        return array_values(array_filter($actions, function ($a) use ($user) {
            return $user->hasPermission($a['permission']) && Route::has($a['route']);
        }));
    }
}
