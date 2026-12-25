<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The size of each message's attachments in bytes, indexed, so the total can be read cheaply before
 * another file is accepted (`walnut.forms.max_attachments_mb`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('files_size')->default(0)->after('files')->index();
        });

        DB::table('form_submissions')->whereNotNull('files')->select(['id', 'files'])->lazyById(200)
            ->each(function (object $row): void {
                $files = json_decode((string) $row->files, true);
                $size = is_array($files) ? (int) array_sum(array_column($files, 'size')) : 0;
                if ($size > 0) {
                    DB::table('form_submissions')->where('id', $row->id)->update(['files_size' => $size]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropIndex(['files_size']);
            $table->dropColumn('files_size');
        });
    }
};
