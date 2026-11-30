<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_menu_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('menu_id')->constrained('cms_menus')->cascadeOnDelete();
            $table->foreignUlid('parent_id')->nullable()->constrained('cms_menu_items')->nullOnDelete();
            $table->string('label_en');
            $table->string('label_bn')->nullable();
            $table->string('link_type', 20)->default('route');
            $table->string('route_name')->nullable();
            $table->string('url')->nullable();
            $table->foreignUlid('cms_page_id')->nullable()->constrained('cms_pages')->nullOnDelete();
            $table->string('target', 10)->default('_self');
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['menu_id', 'parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_menu_items');
    }
};
