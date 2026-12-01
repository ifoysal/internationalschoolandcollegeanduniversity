<?php

namespace Database\Seeders;

use App\Support\IntegrationRegistry;
use Illuminate\Database\Seeder;

class SystemIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        IntegrationRegistry::sync();
    }
}
