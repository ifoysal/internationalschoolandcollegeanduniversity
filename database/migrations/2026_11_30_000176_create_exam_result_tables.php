<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('examination_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campus_id', 'academic_year_id']);
        });

        Schema::create('exam_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 30)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('examination_sessions')->cascadeOnDelete();
            $table->foreignUlid('exam_type_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('grading_scale_version_id')->nullable()->constrained('grading_scale_versions')->nullOnDelete();
            $table->foreignUlid('scheme_id')->nullable()->constrained('assessment_schemes')->nullOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['session_id', 'status']);
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->foreignUlid('room_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_id', 'subject_id']);
        });

        Schema::create('exam_assessment_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignUlid('component_id')->constrained('assessment_components')->cascadeOnDelete();
            $table->decimal('max_marks', 6, 2);
            $table->decimal('pass_marks', 6, 2)->nullable();
            $table->timestamps();

            $table->unique(['exam_subject_id', 'component_id']);
        });

        Schema::create('exam_candidates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->string('admit_card_no', 40)->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'enrollment_id']);
            $table->index('admit_card_no');
        });

        Schema::create('mark_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('candidate_id')->constrained('exam_candidates')->cascadeOnDelete();
            $table->foreignUlid('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignUlid('component_id')->constrained('assessment_components')->cascadeOnDelete();
            $table->decimal('marks', 6, 2)->nullable();
            $table->string('mark_status', 20)->default('entered'); // entered, absent, exempt
            $table->foreignUlid('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['candidate_id', 'exam_subject_id', 'component_id']);
        });

        Schema::create('mark_submissions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignUlid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->timestamps();

            $table->index(['exam_subject_id', 'status']);
        });

        Schema::create('mark_moderations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignUlid('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('delta', 6, 2)->default(0);
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index('exam_subject_id');
        });

        Schema::create('student_subject_results', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('candidate_id')->constrained('exam_candidates')->cascadeOnDelete();
            $table->foreignUlid('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->decimal('total_marks', 8, 2)->nullable();
            $table->string('letter', 5)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->boolean('is_pass')->nullable();
            $table->string('calc_version', 20)->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'exam_subject_id', 'calc_version'], 'ssr_candidate_subject_version');
        });

        Schema::create('student_exam_results', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('candidate_id')->constrained('exam_candidates')->cascadeOnDelete();
            $table->decimal('total_marks', 8, 2)->nullable();
            $table->decimal('gpa', 4, 2)->nullable();
            $table->string('result_status', 30)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('calc_version', 20)->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'calc_version']);
        });

        Schema::create('semester_results', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignUlid('term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->decimal('gpa', 4, 2)->nullable();
            $table->decimal('cgpa', 4, 2)->nullable();
            $table->decimal('credits_earned', 6, 1)->nullable();
            $table->string('standing', 40)->nullable();
            $table->timestamps();

            $table->unique(['enrollment_id', 'term_id']);
        });

        Schema::create('result_publications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'published_at']);
        });

        Schema::create('result_corrections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_exam_result_id')->nullable()->constrained('student_exam_results')->nullOnDelete();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason');
            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['exam_id', 'status']);
        });

        Schema::create('result_approval_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'created_at']);
        });

        Schema::create('transcript_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->string('document_no', 60)->unique();
            $table->foreignUlid('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->index('enrollment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcript_records');
        Schema::dropIfExists('result_approval_histories');
        Schema::dropIfExists('result_corrections');
        Schema::dropIfExists('result_publications');
        Schema::dropIfExists('semester_results');
        Schema::dropIfExists('student_exam_results');
        Schema::dropIfExists('student_subject_results');
        Schema::dropIfExists('mark_moderations');
        Schema::dropIfExists('mark_submissions');
        Schema::dropIfExists('mark_entries');
        Schema::dropIfExists('exam_candidates');
        Schema::dropIfExists('exam_assessment_components');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('exam_types');
        Schema::dropIfExists('examination_sessions');
    }
};
