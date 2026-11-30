<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCampusAssignment;
use App\Models\UserProfile;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InstitutionSeeder extends Seeder
{
    /**
     * Default institution, main campus and a super administrator for
     * local development. Credentials are dev-only and documented.
     */
    public function run(): void
    {
        $institution = Institution::updateOrCreate(
            ['eiin' => '1200000000'],
            [
                'name_en' => 'Bangladesh International School, College & University',
                'name_bn' => 'বাংলাদেশ ইন্টারন্যাশনাল স্কুল, কলেজ এন্ড ইউনিভার্সিটি',
                'registration_no' => 'REG-0001',
                'status' => 'active',
            ],
        );

        $campus = Campus::updateOrCreate(
            ['institution_id' => $institution->id, 'code' => 'MAIN'],
            [
                'name_en' => 'Main Campus',
                'name_bn' => 'প্রধান ক্যাম্পাস',
                'type' => 'mixed',
                'status' => 'active',
            ],
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@institutional-erp.local'],
            [
                'institution_id' => $institution->id,
                'phone' => '01700000000',
                'password' => Hash::make('password'),
                'status' => 'active',
                'must_change_password' => true,
                'phone_verified_at' => now(),
                'email_verified_at' => now(),
            ],
        );

        UserProfile::updateOrCreate(
            ['user_id' => $admin->id],
            [
                'full_name_en' => 'System Administrator',
                'full_name_bn' => 'সিস্টেম প্রশাসক',
                'preferred_locale' => 'en',
            ],
        );

        $superAdmin = Role::whereNull('institution_id')->where('key', 'super_admin')->firstOrFail();

        UserRole::updateOrCreate(
            ['user_id' => $admin->id, 'role_id' => $superAdmin->id],
            ['starts_on' => now()->toDateString()],
        );

        UserCampusAssignment::updateOrCreate(
            ['user_id' => $admin->id, 'campus_id' => $campus->id],
            ['access_level' => UserCampusAssignment::LEVEL_ADMIN],
        );

        $campus->update(['principal_user_id' => $admin->id]);
    }
}
