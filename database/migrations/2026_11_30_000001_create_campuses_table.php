<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campuses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('type', 30)->default('mixed');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->char('principal_user_id', 26)->nullable()->index();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'code']);
        });

        Schema::create('buildings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 30);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['campus_id', 'code']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('building_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('floor_no')->default(0);
            $table->string('room_no', 30);
            $table->string('type', 30)->default('classroom');
            $table->unsignedSmallInteger('capacity')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['building_id', 'room_no']);
            $table->index(['building_id', 'type']);
        });

        Schema::create('campus_settings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();

            $table->unique(['campus_id', 'key']);
        });

        Schema::create('user_campus_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->constrained()->cascadeOnDelete();
            $table->string('access_level', 30)->default('member');
            $table->timestamps();

            $table->unique(['user_id', 'campus_id']);
            $table->index('campus_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_campus_assignments');
        Schema::dropIfExists('campus_settings');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('buildings');
        Schema::dropIfExists('campuses');
    }
};
