<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One table for pages, posts and custom types (docs/03), so revisions, SEO, slugs and search
 * work the same for every content type.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 50);
            $table->string('locale', 10)->default('fa');
            $table->string('title');
            // 190 characters keeps the (type, locale, slug) index inside MySQL's key size limit.
            $table->string('slug', 190);
            $table->string('status', 20)->default('draft');
            // Editor blocks (task 1.5) and custom-type fields (v1 keeps them in JSON, docs/03).
            $table->json('content')->nullable();
            $table->json('fields')->nullable();
            $table->text('excerpt')->nullable();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->index()->constrained('entries')->nullOnDelete();
            $table->string('template', 100)->nullable();
            // UTC, like every timestamp (docs/03); shown in Tehran time.
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // A trashed entry keeps its slug, so it can be restored without a clash.
            $table->unique(['type', 'locale', 'slug']);
            // Archives and the public site: "published posts, newest first".
            $table->index(['type', 'status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};
