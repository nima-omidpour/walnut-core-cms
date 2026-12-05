<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An autosaved copy of a published entry also holds the editor's unsaved search engine fields
 * (task 1.16), so restoring the copy brings them back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_autosaves', function (Blueprint $table): void {
            $table->json('seo')->nullable()->after('terms');
        });
    }

    public function down(): void
    {
        Schema::table('entry_autosaves', function (Blueprint $table): void {
            $table->dropColumn('seo');
        });
    }
};
