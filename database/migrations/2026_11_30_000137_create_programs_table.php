<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('education_level_id')->constrained();
            $table->foreignUlid('curriculum_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 40);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->unsignedSmallInteger('duration_terms')->nullable();
            $table->unsignedSmallInteger('total_credits')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['campus_id', 'code']);
            $table->index(['campus_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
