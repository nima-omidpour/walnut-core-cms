<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Menus (task 1.13, docs/03): a menu fills at most one of the theme's menu locations; its items
| nest and link to an entry (by id, so slug changes never break them) or to a URL.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            // A key from the active theme's menu_locations; one menu per location.
            $table->string('location', 50)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('label', 150);
            // The linked entry (or, later, another linkable model); null for a URL item.
            $table->nullableMorphs('linkable');
            $table->string('url', 2048)->nullable();
            $table->boolean('new_tab')->default(false);
            $table->timestamps();

            $table->index(['menu_id', 'parent_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
    }
};
