<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisions (task 3.1): a snapshot of an entry's content and settings taken on every save, so an
 * editor can compare an earlier version with the current one and restore it. The newest
 * `walnut.content.revisions_keep` are kept per entry. A revision goes with its entry; when its
 * author is deleted the revision stays and the author becomes null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->json('snapshot');
            $table->timestamp('created_at')->nullable();

            // The list of one entry's revisions, newest first, and the pruning of the oldest.
            $table->index(['entry_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisions');
    }
};
