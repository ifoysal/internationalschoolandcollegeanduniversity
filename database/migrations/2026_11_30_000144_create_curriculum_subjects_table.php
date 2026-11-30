<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('curriculum_version_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('education_level_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_compulsory')->default(true);
            $table->decimal('credit_hours', 4, 1)->nullable();
            $table->decimal('full_marks', 6, 2)->nullable();
            $table->timestamps();

            $table->unique(['curriculum_version_id', 'subject_id', 'education_level_id'], 'curr_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_subjects');
    }
};
