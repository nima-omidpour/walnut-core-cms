<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Search engine settings of one entry or term (docs/03 `seo_meta`). Task 1.10 stores term SEO
 * here; the SEO module (task 1.16) adds entries and builds the page head from it. Empty fields
 * fall back to the term's or entry's own name and description.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table): void {
            $table->id();
            $table->morphs('seoable');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('canonical', 2048)->nullable();
            // null (index, follow), or an allow-listed value such as "noindex,follow".
            $table->string('robots', 50)->nullable();
            // A media id; the media library arrives in task 1.11, so there is no foreign key yet.
            $table->unsignedBigInteger('og_image_id')->nullable();
            $table->json('schema')->nullable();
            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
