<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
