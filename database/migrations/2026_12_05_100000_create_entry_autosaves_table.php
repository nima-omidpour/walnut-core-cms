<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Autosaved copies of published and scheduled entries (task 1.8): the editor's unsaved work,
 * kept apart from the live entry so half-finished edits never go public. One copy per entry and
 * user; drafts autosave into the entry itself and have no copy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entry_autosaves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('title');
            // As typed: normalised and made unique only when the entry itself is saved.
            $table->string('slug', 190)->nullable();
            $table->text('excerpt')->nullable();
            $table->json('content')->nullable();
            $table->json('fields')->nullable();
            // Term ids, checked when the copy was saved.
            $table->json('terms')->nullable();
            $table->timestamps();

            $table->unique(['entry_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entry_autosaves');
    }
};
