<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->after('title_bn');
        });

        $used = [];
        foreach (DB::table('announcements')->select('id', 'title')->orderBy('id')->cursor() as $row) {
            $base = Str::slug($row->title) ?: 'announcement';
            $slug = $base;
            $i = 2;
            while (isset($used[$slug])) {
                $slug = $base.'-'.$i++;
            }
            $used[$slug] = true;
            DB::table('announcements')->where('id', $row->id)->update(['slug' => $slug]);
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->string('slug', 160)->nullable(false)->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
