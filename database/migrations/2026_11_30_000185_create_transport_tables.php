<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('vehicle_no', 30);
            $table->string('type', 20)->default('bus');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('registration_no', 40)->nullable();
            $table->string('make_model')->nullable();
            $table->string('color', 30)->nullable();
            $table->date('insurance_expiry_on')->nullable();
            $table->date('fitness_expiry_on')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'vehicle_no']);
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('license_no', 40)->nullable();
            $table->date('license_expiry_on')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('direction', 20)->default('both');
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->unsignedBigInteger('monthly_fee_poisha')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'code']);
        });

        Schema::create('transport_stops', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->text('address')->nullable();
            $table->string('landmark')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transport_route_stops', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('transport_route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->foreignUlid('transport_stop_id')->constrained('transport_stops')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence')->default(0);
            $table->time('pickup_time')->nullable();
            $table->time('drop_time')->nullable();
            $table->timestamps();

            $table->unique(['transport_route_id', 'transport_stop_id'], 'trs_route_stop_unique');
        });

        Schema::create('student_transport_allocations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUlid('transport_route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->foreignUlid('transport_stop_id')->constrained('transport_stops')->cascadeOnDelete();
            $table->foreignUlid('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->date('allocated_on');
            $table->date('ends_on')->nullable();
            $table->unsignedBigInteger('monthly_fee_poisha')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transport_allocations');
        Schema::dropIfExists('transport_route_stops');
        Schema::dropIfExists('transport_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('vehicles');
    }
};
