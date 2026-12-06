<?php

use App\Modules\Portfolio\PortfolioServiceProvider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Portfolio module's "project type" taxonomy (task 3.2). Taxonomies are rows, so a module
 * that declares one for its content type creates the row in a migration. An existing row (the
 * module was enabled before, or someone renamed it) is left as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('taxonomies')->insertOrIgnore([
            'key' => PortfolioServiceProvider::TAXONOMY,
            'name' => 'نوع پروژه',
            'hierarchical' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Only while it is empty: terms editors made are never deleted by a rollback.
        $id = DB::table('taxonomies')->where('key', PortfolioServiceProvider::TAXONOMY)->value('id');
        if ($id !== null && ! DB::table('terms')->where('taxonomy_id', $id)->exists()) {
            DB::table('taxonomies')->where('id', $id)->delete();
        }
    }
};
