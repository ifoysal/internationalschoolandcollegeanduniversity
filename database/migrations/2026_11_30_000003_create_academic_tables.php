<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Academic calendar ----------
        Schema::create('academic_years', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('planned')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'name']);
            $table->index(['institution_id', 'status']);
        });

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 20)->default('term');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->timestamps();

            $table->unique(['academic_year_id', 'sequence']);
        });

        Schema::create('academic_calendar_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 30)->default('holiday');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->index(['campus_id', 'starts_on']);
        });

        // ---------- Organization structure ----------
        Schema::create('education_levels', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('category', 40);
            $table->timestamps();

            $table->index('category');
        });

        Schema::create('faculties', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['campus_id', 'code']);
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('faculty_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->char('head_employee_id', 26)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['campus_id', 'code']);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['campus_id', 'name']);
        });

        // ---------- Curriculum ----------
        Schema::create('curricula', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('source_url')->nullable();
            $table->timestamps();
        });

        Schema::create('curriculum_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('curriculum_id')->constrained()->cascadeOnDelete();
            $table->string('version', 40);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->unique(['curriculum_id', 'version']);
        });

        Schema::create('subject_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('subject_groups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->foreignUlid('subject_category_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_credit_based')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_credit_based']);
        });

        // ---------- Programs, classes, sections ----------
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

        Schema::create('classes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('education_level_id')->constrained();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['program_id', 'name_en']);
            $table->index(['campus_id', 'education_level_id']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('class_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->foreignUlid('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('room_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['class_id', 'academic_year_id', 'name'], 'section_unique');
            $table->index(['academic_year_id', 'status']);
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->timestamps();

            $table->unique(['program_id', 'name']);
        });

        Schema::create('subject_combinations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['group_id', 'name']);
        });

        Schema::create('subject_combination_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('combination_id')->constrained('subject_combinations')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['combination_id', 'subject_id']);
        });

        Schema::create('subject_prerequisites', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('prerequisite_subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('min_grade', 10)->nullable();
            $table->timestamps();

            $table->unique(['subject_id', 'prerequisite_subject_id']);
        });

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

        // ---------- Assessment & grading ----------
        Schema::create('assessment_schemes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('curriculum_version_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('assessment_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('scheme_id')->constrained('assessment_schemes')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 30);
            $table->decimal('max_marks', 6, 2);
            $table->decimal('pass_marks', 6, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('grading_scales', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->foreignUlid('curriculum_version_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('grading_scale_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('grading_scale_id')->constrained()->cascadeOnDelete();
            $table->string('version', 40);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->char('approved_by', 26)->nullable()->index();
            $table->timestamps();

            $table->unique(['grading_scale_id', 'version']);
        });

        Schema::create('grading_scale_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('version_id')->constrained('grading_scale_versions')->cascadeOnDelete();
            $table->decimal('min_percent', 5, 2);
            $table->decimal('max_percent', 5, 2);
            $table->string('letter', 5);
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('remark')->nullable();
            $table->timestamps();

            $table->index(['version_id', 'min_percent', 'max_percent']);
        });

        Schema::create('promotion_policies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('effective_from')->nullable();
            $table->decimal('min_attendance_pct', 5, 2)->nullable();
            $table->decimal('min_gpa', 4, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('graduation_policies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('effective_from')->nullable();
            $table->decimal('min_cgpa', 4, 2)->nullable();
            $table->unsignedSmallInteger('min_credits')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graduation_policies');
        Schema::dropIfExists('promotion_policies');
        Schema::dropIfExists('grading_scale_rules');
        Schema::dropIfExists('grading_scale_versions');
        Schema::dropIfExists('grading_scales');
        Schema::dropIfExists('assessment_components');
        Schema::dropIfExists('assessment_schemes');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('curriculum_subjects');
        Schema::dropIfExists('subject_prerequisites');
        Schema::dropIfExists('subject_combination_items');
        Schema::dropIfExists('subject_combinations');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('subject_groups');
        Schema::dropIfExists('subject_categories');
        Schema::dropIfExists('curriculum_versions');
        Schema::dropIfExists('curricula');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('education_levels');
        Schema::dropIfExists('academic_calendar_events');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('academic_years');
    }
};
