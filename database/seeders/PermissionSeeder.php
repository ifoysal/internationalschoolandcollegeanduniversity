<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Phase 1 permission catalog. Module permissions are appended by
     * later phases; keys follow `module.resource.action`.
     */
    private const PERMISSIONS = [
        // Institution & campus
        ['institution.view', 'institution', 'View institution profile'],
        ['institution.update', 'institution', 'Update institution profile'],
        ['institution.manage', 'institution', 'Manage institution settings'],
        ['campus.view', 'campus', 'View campuses'],
        ['campus.create', 'campus', 'Create campuses'],
        ['campus.update', 'campus', 'Update campuses'],
        ['campus.manage', 'campus', 'Manage campus assignments'],
        ['building.view', 'building', 'View buildings and rooms'],
        ['building.manage', 'building', 'Manage buildings and rooms'],
        // Identity & access
        ['users.view', 'users', 'View users'],
        ['users.create', 'users', 'Create users'],
        ['users.update', 'users', 'Update users'],
        ['users.suspend', 'users', 'Suspend or activate users'],
        ['users.manage', 'users', 'Manage user roles and sessions'],
        ['roles.view', 'roles', 'View roles and permissions'],
        ['roles.manage', 'roles', 'Manage roles and permissions'],
        ['audit.view', 'audit', 'View audit logs'],
        ['audit.export', 'audit', 'Export audit logs'],
        ['files.view', 'files', 'View file registry'],
        ['files.upload', 'files', 'Upload files'],
        ['files.delete', 'files', 'Delete files'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as [$key, $module, $description]) {
            Permission::updateOrCreate(
                ['key' => $key],
                ['module' => $module, 'description' => $description],
            );
        }
    }
}
