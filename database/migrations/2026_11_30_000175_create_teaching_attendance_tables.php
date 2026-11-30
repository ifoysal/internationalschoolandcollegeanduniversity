<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // HR reference (needed by employees; full HR module is a later phase)
        Schema::create('designations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 30)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('designation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_no', 40)->unique();
            $table->date('joined_on')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campus_id', 'status']);
        });

        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('class_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30)->default('subject_teacher');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['employee_id', 'academic_year_id']);
            $table->index(['section_id', 'subject_id']);
        });

        Schema::create('class_routines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('section_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->index(['section_id', 'academic_year_id']);
        });

        Schema::create('routine_periods', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('routine_id')->constrained('class_routines')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 1=Sat..7=Fri convention documented in UI
            $table->unsignedTinyInteger('period_no');
            $table->foreignUlid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('room_id')->nullable()->constrained()->nullOnDelete();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->timestamps();

            $table->index(['routine_id', 'weekday', 'period_no']);
        });

        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->constrained('teacher_assignments')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignUlid('file_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index('assignment_id');
        });

        Schema::create('teaching_materials', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->constrained('teacher_assignments')->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 40)->nullable();
            $table->foreignUlid('file_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->timestamps();

            $table->index('assignment_id');
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('section_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignUlid('file_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->date('due_on')->nullable();
            $table->decimal('max_marks', 6, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['section_id', 'status']);
        });

        Schema::create('homework', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('section_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamps();

            $table->index(['section_id', 'due_on']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('marks', 6, 2)->nullable();
            $table->string('status', 20)->default('submitted');
            $table->timestamps();

            $table->unique(['assignment_id', 'enrollment_id']);
        });

        // ---- Attendance ----
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('section_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('period_id')->nullable()->constrained('routine_periods')->nullOnDelete();
            $table->foreignUlid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->date('session_date');
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['section_id', 'session_date']);
        });

        Schema::create('student_attendance', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignUlid('enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('remark')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'enrollment_id']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('attendance_id')->constrained('student_attendance')->cascadeOnDelete();
            $table->string('old_status', 20);
            $table->string('new_status', 20);
            $table->text('reason');
            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['attendance_id', 'status']);
        });

        Schema::create('attendance_correction_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('correction_id')->constrained('attendance_corrections')->cascadeOnDelete();
            $table->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 20);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_attendance', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('in_at')->nullable();
            $table->time('out_at')->nullable();
            $table->string('status', 20)->default('present');
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->boolean('is_paid')->default(true);
            $table->unsignedSmallInteger('max_days')->nullable();
            $table->timestamps();

            $table->unique(['campus_id', 'code']);
        });

        Schema::create('leave_applications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('applicant_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('leave_type_id')->constrained()->cascadeOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('leave_applications')->cascadeOnDelete();
            $table->foreignUlid('approver_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 20);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('device_type', 40);
            $table->string('vendor')->nullable();
            $table->string('identifier')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('attendance_import_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('device_id')->nullable()->constrained('attendance_devices')->nullOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payload_ref')->nullable();
            $table->unsignedInteger('rows_count')->default(0);
            $table->string('status', 20)->default('processed');
            $table->timestamps();

            $table->index(['campus_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_import_logs');
        Schema::dropIfExists('attendance_devices');
        Schema::dropIfExists('leave_approvals');
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('employee_attendance');
        Schema::dropIfExists('attendance_correction_approvals');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('student_attendance');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('homework');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('teaching_materials');
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('routine_periods');
        Schema::dropIfExists('class_routines');
        Schema::dropIfExists('teacher_assignments');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('designations');
    }
};
