<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostels', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('type', 20)->default('mixed'); // boys/girls/mixed/staff
            $table->string('warden_name')->nullable();
            $table->string('warden_phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'code']);
        });

        Schema::create('hostel_buildings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->unsignedSmallInteger('floors')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['hostel_id', 'code']);
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hostel_building_id')->constrained('hostel_buildings')->cascadeOnDelete();
            $table->string('room_no', 30);
            $table->string('type', 20)->default('shared'); // single/shared/dormitory
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->unsignedBigInteger('monthly_fee_poisha')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['hostel_building_id', 'room_no']);
        });

        Schema::create('hostel_beds', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hostel_room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->string('bed_no', 20);
            $table->unsignedBigInteger('monthly_fee_poisha')->nullable();
            $table->string('status', 20)->default('available')->index(); // available/occupied/maintenance
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['hostel_room_id', 'bed_no']);
        });

        Schema::create('hostel_allocations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUlid('hostel_bed_id')->constrained('hostel_beds')->cascadeOnDelete();
            $table->date('allocated_on');
            $table->date('ends_on')->nullable();
            $table->unsignedBigInteger('monthly_fee_poisha')->nullable();
            $table->string('status', 20)->default('active')->index(); // active/vacated
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'status']);
        });

        Schema::create('hostel_visitors', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->foreignUlid('hostel_allocation_id')->nullable()->constrained('hostel_allocations')->nullOnDelete();
            $table->string('visitor_name');
            $table->string('visitor_phone', 30)->nullable();
            $table->string('relation', 60)->nullable();
            $table->timestamp('in_at')->nullable();
            $table->timestamp('out_at')->nullable();
            $table->foreignUlid('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hostel_attendance', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hostel_allocation_id')->constrained('hostel_allocations')->cascadeOnDelete();
            $table->date('att_date');
            $table->string('status', 20)->default('present'); // present/absent/leave/outing
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['hostel_allocation_id', 'att_date']);
        });

        Schema::create('hostel_complaints', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->foreignUlid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('normal'); // low/normal/high/urgent
            $table->string('status', 20)->default('open')->index(); // open/in_progress/resolved/closed
            $table->text('resolution')->nullable();
            $table->foreignUlid('raised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_complaints');
        Schema::dropIfExists('hostel_attendance');
        Schema::dropIfExists('hostel_visitors');
        Schema::dropIfExists('hostel_allocations');
        Schema::dropIfExists('hostel_beds');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostel_buildings');
        Schema::dropIfExists('hostels');
    }
};
