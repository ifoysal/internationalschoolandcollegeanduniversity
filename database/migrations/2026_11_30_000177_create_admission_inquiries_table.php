<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_inquiries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignUlid('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30);
            $table->string('guardian_name')->nullable();
            $table->text('message')->nullable();
            $table->string('source', 40)->default('website');
            $table->string('status', 30)->default('new')->index();
            $table->char('assigned_to', 26)->nullable()->index();
            $table->text('admin_notes')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_inquiries');
    }
};
