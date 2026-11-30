<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_reports', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('report_key', 60);
            $table->string('frequency', 20)->default('weekly'); // daily/weekly/monthly
            $table->json('params')->nullable(); // report filters
            $table->json('recipients')->nullable(); // user ids or emails
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('export_batches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('report_key', 60);
            $table->string('format', 10)->default('csv');
            $table->json('params')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->string('status', 20)->default('completed'); // queued/processing/completed/failed
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_batches');
        Schema::dropIfExists('scheduled_reports');
    }
};
