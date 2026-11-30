<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * System roles (institution_id = null). Institutions may clone or
     * extend these with custom roles. `all` grants the full Phase 1 catalog.
     */
    private const ROLES = [
        'super_admin' => [
            'name' => 'Super Administrator',
            'name_bn' => 'সুপার অ্যাডমিন',
            'permissions' => 'all',
        ],
        'institution_admin' => [
            'name' => 'Institution Administrator',
            'name_bn' => 'প্রতিষ্ঠান প্রশাসক',
            'permissions' => 'all',
        ],
        'campus_admin' => [
            'name' => 'Campus Administrator',
            'name_bn' => 'ক্যাম্পাস প্রশাসক',
            'permissions' => [
                'campus.view', 'campus.update', 'building.view', 'building.manage',
                'users.view', 'users.create', 'users.update',
                'audit.view', 'files.view', 'files.upload',
            ],
        ],
        'registrar' => [
            'name' => 'Registrar',
            'name_bn' => 'রেজিস্ট্রার',
            'permissions' => [
                'users.view', 'users.create', 'users.update',
                'campus.view', 'building.view', 'audit.view',
                'students.view', 'students.manage', 'student_medical.view',
                'admissions.view', 'admissions.manage',
                'enrollments.view', 'enrollments.manage',
                'files.view', 'files.upload',
            ],
        ],
        'accounts_admin' => [
            'name' => 'Accounts Administrator',
            'name_bn' => 'হিসাব প্রশাসক',
            'permissions' => ['campus.view', 'users.view', 'files.view', 'files.upload'],
        ],
        'teacher' => [
            'name' => 'Teacher',
            'name_bn' => 'শিক্ষক',
            'permissions' => ['campus.view', 'files.view', 'files.upload'],
        ],
        'student' => [
            'name' => 'Student',
            'name_bn' => 'শিক্ষার্থী',
            'permissions' => ['files.upload'],
        ],
        'parent' => [
            'name' => 'Parent / Guardian',
            'name_bn' => 'অভিভাবক',
            'permissions' => [],
        ],
    ];

    public function run(): void
    {
        $allKeys = Permission::pluck('key')->all();

        foreach (self::ROLES as $key => $definition) {
            $role = Role::updateOrCreate(
                ['institution_id' => null, 'key' => $key],
                [
                    'name' => $definition['name'],
                    'name_bn' => $definition['name_bn'],
                    'is_system' => true,
                ],
            );

            $keys = $definition['permissions'] === 'all'
                ? $allKeys
                : $definition['permissions'];

            $permissionIds = Permission::whereIn('key', $keys)->pluck('id');
            $role->permissions()->sync($permissionIds);
        }
    }
}
