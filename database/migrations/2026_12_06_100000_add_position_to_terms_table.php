<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The order of terms among their siblings (task 1.10): categories are arranged by drag and drop,
 * and lists show them in that order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terms', function (Blueprint $table): void {
            $table->unsignedInteger('position')->default(0)->after('description');
            $table->index(['taxonomy_id', 'parent_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::table('terms', function (Blueprint $table): void {
            $table->dropIndex(['taxonomy_id', 'parent_id', 'position']);
            $table->dropColumn('position');
        });
    }
};
