<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * employee_profiles was briefly created by 000160_portal_identity_tables
 * before the canonical `employees` table (migration 000175) landed.
 * The employees table is the single employee identity — drop the duplicate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('employee_profiles');
    }

    public function down(): void
    {
        // Intentionally not recreating the duplicate table.
    }
};
