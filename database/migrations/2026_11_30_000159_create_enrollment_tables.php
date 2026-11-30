<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignUlid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('roll_no', 40)->nullable();
            $table->foreignUlid('curriculum_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['section_id', 'roll_no'], 'enrollment_section_roll_unique');
            $table->index(['student_id', 'academic_year_id', 'status']);
            $table->index(['campus_id', 'academic_year_id', 'status']);
        });

        Schema::create('enrollment_status_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->foreignUlid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['enrollment_id', 'changed_at']);
        });

        Schema::create('enrollment_promotions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('from_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('to_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('policy_id')->nullable()->constrained('promotion_policies')->nullOnDelete();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('from_enrollment_id');
        });

        Schema::create('enrollment_subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_optional')->default(false);
            $table->timestamps();

            $table->unique(['enrollment_id', 'subject_id']);
        });

        Schema::create('course_registrations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('registered');
            $table->foreignUlid('advisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('credits', 4, 1)->nullable();
            $table->timestamps();

            $table->unique(['enrollment_id', 'term_id', 'subject_id']);
        });

        Schema::create('student_transfers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('from_enrollment_id')->nullable()->constrained('student_enrollments')->nullOnDelete();
            $table->foreignUlid('to_campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->foreignUlid('to_program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('status', 20)->default('requested');
            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transfers');
        Schema::dropIfExists('course_registrations');
        Schema::dropIfExists('enrollment_subjects');
        Schema::dropIfExists('enrollment_promotions');
        Schema::dropIfExists('enrollment_status_histories');
        Schema::dropIfExists('student_enrollments');
    }
};
