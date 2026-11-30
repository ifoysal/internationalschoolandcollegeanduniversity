<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            $table->foreignUlid('institution_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        // Global rows (institution_id NULL) coexist with per-institution rows.
        Schema::table('payment_gateways', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->unique(['institution_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            $table->dropUnique(['institution_id', 'key']);
            $table->unique('key');
            $table->dropConstrainedForeignId('institution_id');
        });
    }
};
