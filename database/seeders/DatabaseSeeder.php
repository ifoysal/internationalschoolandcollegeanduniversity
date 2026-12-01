<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            InstitutionSeeder::class,
            AcademicSeeder::class,
            WebsiteSeeder::class,
            ExamTypeSeeder::class,
            FinanceSeeder::class,
            SystemIntegrationSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
