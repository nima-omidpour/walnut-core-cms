<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Taxonomies (category, tag, and any a module adds) and their terms. Categories nest through
 * terms.parent_id (docs/03).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxonomies', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('name', 100);
            $table->boolean('hierarchical')->default(false);
            $table->timestamps();
        });

        Schema::create('terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('taxonomy_id')->index()->constrained('taxonomies')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->index()->constrained('terms')->nullOnDelete();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['taxonomy_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms');
        Schema::dropIfExists('taxonomies');
    }
};
