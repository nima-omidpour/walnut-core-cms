<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes from the performance pass (task 2.4), each for queries that otherwise read or sort
 * the whole table:
 *
 * - entries (type, status, locale, deleted_at, published_at) replaces (type, status,
 *   published_at). Every public list, archive, count and the sitemap filters on all five, and
 *   orders by published_at (then id, which InnoDB keeps at the end of every secondary index),
 *   so counts and pages are read from the index alone.
 * - entries (status, published_at): the every-minute scheduled-publish job and the dashboard's
 *   scheduled and pending cards, which filter by status without a type.
 * - entries (type, deleted_at, updated_at): the admin list's default order.
 * - media (collection_name, created_at): the media library's default order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->index(['type', 'status', 'locale', 'deleted_at', 'published_at'], 'entries_public_list_index');
            $table->index(['status', 'published_at'], 'entries_status_published_at_index');
            $table->index(['type', 'deleted_at', 'updated_at'], 'entries_admin_list_index');
        });

        // Dropped after the new index exists, so lists never run without one.
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropIndex(['type', 'status', 'published_at']);
        });

        Schema::table('media', function (Blueprint $table): void {
            $table->index(['collection_name', 'created_at'], 'media_collection_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropIndex('media_collection_created_at_index');
        });

        Schema::table('entries', function (Blueprint $table): void {
            $table->index(['type', 'status', 'published_at']);
        });

        Schema::table('entries', function (Blueprint $table): void {
            $table->dropIndex('entries_public_list_index');
            $table->dropIndex('entries_status_published_at_index');
            $table->dropIndex('entries_admin_list_index');
        });
    }
};
