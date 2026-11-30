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
    }

    public function down(): void
    {
        Schema::dropIfExists('campuses');
    }
};
