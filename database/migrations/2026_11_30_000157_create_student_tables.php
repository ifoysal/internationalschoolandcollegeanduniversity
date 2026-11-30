<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Geo reference (needed by student_addresses) ----
        Schema::create('geo_divisions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 10)->unique();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('geo_districts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('division_id')->constrained('geo_divisions')->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();

            $table->unique(['division_id', 'name_en']);
        });

        Schema::create('geo_upazilas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('district_id')->constrained('geo_districts')->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->timestamps();

            $table->unique(['district_id', 'name_en']);
        });

        // ---- Students ----
        Schema::create('students', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('student_no', 40);
            $table->string('status', 30)->default('applicant')->index();
            $table->date('admitted_on')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'student_no']);
            $table->index(['institution_id', 'status']);
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->date('dob')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('birth_reg_no', 60)->nullable();
            $table->string('nid_no', 30)->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->string('nationality', 60)->default('Bangladeshi');
            $table->timestamps();
        });

        Schema::create('student_identifiers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('value', 120);
            $table->timestamps();

            $table->unique(['type', 'value']);
            $table->index('student_id');
        });

        Schema::create('student_addresses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('present');
            $table->foreignUlid('division_id')->nullable()->constrained('geo_divisions')->nullOnDelete();
            $table->foreignUlid('district_id')->nullable()->constrained('geo_districts')->nullOnDelete();
            $table->foreignUlid('upazila_id')->nullable()->constrained('geo_upazilas')->nullOnDelete();
            $table->string('line')->nullable();
            $table->timestamps();

            $table->index('student_id');
        });

        // ---- Guardians ----
        Schema::create('guardians', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('occupation')->nullable();
            $table->string('nid_no', 30)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('phone');
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('guardian_id')->constrained()->cascadeOnDelete();
            $table->string('relation', 30);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_emergency')->default(false);
            $table->boolean('can_pay')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignUlid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'guardian_id', 'ends_on'], 'student_guardian_unique');
            $table->index(['student_id', 'is_primary']);
        });

        // ---- Student records ----
        Schema::create('student_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->foreignUlid('file_id')->nullable()->constrained('file_uploads')->nullOnDelete();
            $table->foreignUlid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'type']);
        });

        Schema::create('student_previous_education', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('institution_name');
            $table->string('level', 60)->nullable();
            $table->string('result', 60)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->timestamps();

            $table->index('student_id');
        });

        Schema::create('student_medical_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('allergies')->nullable();
            $table->string('conditions')->nullable();
            $table->string('medications')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('student_id');
        });

        Schema::create('student_status_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->foreignUlid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['student_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_status_histories');
        Schema::dropIfExists('student_medical_records');
        Schema::dropIfExists('student_previous_education');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('student_addresses');
        Schema::dropIfExists('student_identifiers');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('students');
        Schema::dropIfExists('geo_upazilas');
        Schema::dropIfExists('geo_districts');
        Schema::dropIfExists('geo_divisions');
    }
};
