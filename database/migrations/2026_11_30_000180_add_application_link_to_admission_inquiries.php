<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_inquiries', function (Blueprint $table) {
            $table->foreignUlid('admission_application_id')
                ->nullable()
                ->after('assigned_to')
                ->constrained('admission_applications')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('admission_inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admission_application_id');
        });
    }
};
