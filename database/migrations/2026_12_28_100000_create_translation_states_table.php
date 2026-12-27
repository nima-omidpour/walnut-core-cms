<?php

use App\Core\I18n\Locale;
use App\Core\Translation\Support\EntryDocument;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Keeping translations up to date (ADR 0021): for each translated entry, the main-language texts it
| was last matched with, whether they changed since, and the state of an automatic translation.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_states', function (Blueprint $table): void {
            $table->id();
            // The translation (never the entry in the main language).
            $table->foreignId('entry_id')->unique()->constrained('entries')->cascadeOnDelete();
            // The main-language entry as it was when the translation was last matched with it.
            $table->json('snapshot');
            $table->boolean('outdated')->default(false);
            // When its texts were last translated automatically or marked as up to date.
            $table->timestamp('translated_at')->nullable();
            // queued, running, failed or ready (a copy waits for the requester); null: nothing going on.
            $table->string('status', 20)->nullable();
            $table->string('error', 20)->nullable();
            $table->timestamp('status_at')->nullable();
            // The automatic translation this row is waiting for; an older job finds another value and stops.
            $table->ulid('run')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            // What becomes the snapshot when the requester saves the copy of a published translation.
            $table->json('pending')->nullable();
            $table->timestamps();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_states');
    }

    /** Translations that exist already start as matched with the main language as it is now. */
    private function backfill(): void
    {
        $main = Locale::default()->value;

        DB::table('entries')
            ->whereNotNull('translation_key')
            ->where('locale', '!=', $main)
            ->select(['id', 'translation_key'])
            ->chunkById(100, function ($translations) use ($main): void {
                foreach ($translations as $translation) {
                    $source = DB::table('entries')
                        ->where('translation_key', $translation->translation_key)
                        ->where('locale', $main)
                        ->first();
                    if ($source === null) {
                        continue;
                    }
                    $seo = DB::table('seo_meta')->where('seoable_type', 'App\\Core\\Content\\Models\\Entry')->where('seoable_id', $source->id)->first();

                    DB::table('translation_states')->insert([
                        'entry_id' => $translation->id,
                        'snapshot' => json_encode(EntryDocument::shape(
                            title: (string) $source->title,
                            excerpt: $source->excerpt,
                            content: json_decode((string) $source->content, true) ?: [],
                            fields: json_decode((string) $source->fields, true) ?: [],
                            terms: DB::table('entry_term')->where('entry_id', $source->id)->pluck('term_id')->all(),
                            seoTitle: $seo?->title,
                            seoDescription: $seo?->description,
                            seoImage: $seo?->og_image_id,
                        ), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'outdated' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }
};
