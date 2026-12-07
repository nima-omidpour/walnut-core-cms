<?php

use App\Core\Content\Jobs\RebuildSearchIndexJob;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Site search (task 3.5, ADR 0014): the normalised text of each entry (title, summary, block and
 * field text), written by IndexEntry. MySQL and MariaDB get a FULLTEXT index on it; SQLite
 * (development) searches it with LIKE. Existing entries are indexed by a queued job.
 */
return new class extends Migration
{
    public function up(): void
    {
        $fullText = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        Schema::table('entries', function (Blueprint $table) use ($fullText): void {
            $table->mediumText('search_text')->nullable();

            if ($fullText) {
                $table->fullText('search_text');
            }
        });

        if (DB::table('entries')->exists()) {
            RebuildSearchIndexJob::dispatch();
        }
    }

    public function down(): void
    {
        $fullText = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        Schema::table('entries', function (Blueprint $table) use ($fullText): void {
            if ($fullText) {
                $table->dropFullText(['search_text']);
            }
            $table->dropColumn('search_text');
        });
    }
};
