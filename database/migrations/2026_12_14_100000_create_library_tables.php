<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The content library (task 3.3, ADR 0013). A reusable block is a named group of blocks that
 * entries refer to by id (edit once, every page changes). A page template is a named group of
 * blocks that is copied into a new entry. Neither is tied to a content type.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['reusable_blocks', 'page_templates'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100);
                $table->json('content');
                $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('page_templates');
        Schema::dropIfExists('reusable_blocks');
    }
};
