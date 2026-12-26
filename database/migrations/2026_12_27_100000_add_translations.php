<?php

use App\Core\I18n\Locale;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Multilingual content (task 4.1, ADR 0020). Entries that are translations of each other share a
| translation_key, one per language; a term keeps one row and gets its name, slug and description
| in other languages; a menu belongs to a language, and a location holds one menu per language.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->ulid('translation_key')->nullable()->after('locale');
            $table->unique(['translation_key', 'locale']);
        });

        Schema::create('term_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            // The term's own taxonomy, repeated here so slugs can be unique within it.
            $table->foreignId('taxonomy_id')->constrained('taxonomies')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['term_id', 'locale']);
            $table->unique(['taxonomy_id', 'locale', 'slug']);
        });

        Schema::table('menus', function (Blueprint $table): void {
            $table->string('locale', 10)->default(Locale::default()->value)->after('name');
        });
        Schema::table('menus', function (Blueprint $table): void {
            $table->dropUnique(['location']);
            $table->unique(['location', 'locale']);
        });
    }

    public function down(): void
    {
        // One menu per location again: those of other languages lose theirs.
        DB::table('menus')->where('locale', '!=', Locale::default()->value)->update(['location' => null]);

        Schema::table('menus', function (Blueprint $table): void {
            $table->dropUnique(['location', 'locale']);
            $table->unique(['location']);
        });
        Schema::table('menus', function (Blueprint $table): void {
            $table->dropColumn('locale');
        });

        Schema::dropIfExists('term_translations');

        Schema::table('entries', function (Blueprint $table): void {
            $table->dropUnique(['translation_key', 'locale']);
        });
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropColumn('translation_key');
        });
    }
};
