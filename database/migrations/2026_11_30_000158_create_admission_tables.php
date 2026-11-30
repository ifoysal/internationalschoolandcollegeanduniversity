<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['academic_year_id', 'campus_id', 'name']);
        });

        Schema::create('admission_circulars', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('admission_sessions')->cascadeOnDelete();
            $table->foreignUlid('program_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->unsignedInteger('seats')->nullable();
            $table->unsignedBigInteger('fee_poisha')->nullable();
            $table->text('rules_text')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['session_id', 'status']);
        });

        Schema::create('admission_applications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('reference', 26)->unique();
            $table->foreignUlid('session_id')->constrained('admission_sessions')->cascadeOnDelete();
            $table->foreignUlid('circular_id')->constrained('admission_circulars')->cascadeOnDelete();
            $table->string('applicant_name');
            $table->date('applicant_dob')->nullable();
            $table->string('guardian_phone', 30);
            $table->string('guardian_name')->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->foreignUlid('student_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('duplicate_flag')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['session_id', 'status']);
            $table->index('guardian_phone');
        });

        Schema::create('admission_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('type', 40);
            $table->foreignUlid('file_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->timestamps();

            $table->index(['application_id', 'type']);
        });

        Schema::create('admission_reviews', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->foreignUlid('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 30);
            $table->text('note')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['application_id', 'reviewed_at']);
        });

        Schema::create('admission_test_schedules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('admission_sessions')->cascadeOnDelete();
            $table->string('name');
            $table->date('test_date');
            $table->time('starts_at')->nullable();
            $table->unsignedSmallInteger('max_marks')->default(100);
            $table->timestamps();

            $table->index(['session_id', 'test_date']);
        });

        Schema::create('admission_test_results', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('schedule_id')->constrained('admission_test_schedules')->cascadeOnDelete();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->decimal('marks', 6, 2)->nullable();
            $table->string('result', 20)->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'application_id']);
        });

        Schema::create('admission_interviews', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('panel')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('interviewed_at')->nullable();
            $table->timestamps();

            $table->index('application_id');
        });

        Schema::create('admission_merit_lists', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('admission_sessions')->cascadeOnDelete();
            $table->foreignUlid('circular_id')->nullable()->constrained('admission_circulars')->nullOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['session_id', 'status']);
        });

        Schema::create('admission_merit_list_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('list_id')->constrained('admission_merit_lists')->cascadeOnDelete();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->unsignedInteger('rank')->nullable();
            $table->string('quota_type', 30)->nullable();
            $table->timestamps();

            $table->unique(['list_id', 'application_id']);
            $table->index(['list_id', 'rank']);
        });

        Schema::create('admission_offers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('status', 20)->default('sent');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['application_id', 'status']);
        });

        Schema::create('admission_waitlists', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->unsignedInteger('position')->nullable();
            $table->string('status', 20)->default('waiting');
            $table->timestamps();

            $table->index(['application_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_waitlists');
        Schema::dropIfExists('admission_offers');
        Schema::dropIfExists('admission_merit_list_items');
        Schema::dropIfExists('admission_merit_lists');
        Schema::dropIfExists('admission_interviews');
        Schema::dropIfExists('admission_test_results');
        Schema::dropIfExists('admission_test_schedules');
        Schema::dropIfExists('admission_reviews');
        Schema::dropIfExists('admission_documents');
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('admission_circulars');
        Schema::dropIfExists('admission_sessions');
    }
};
