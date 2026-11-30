<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['institution_id', 'key']);
            $table->index('is_system');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
