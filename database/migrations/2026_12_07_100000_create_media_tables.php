<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| The media library (task 1.11, ADR 0008): spatie/laravel-medialibrary's `media` table plus
| the library's own columns, folders, the library that owns every file, and chunked uploads.
*/
return new class extends Migration
{
    public function up(): void
    {
        // Every media row belongs to a library (the package needs an owning model). There is
        // one, `default`; modules could add private libraries later.
        Schema::create('media_libraries', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 50)->unique();
            $table->timestamps();
        });

        DB::table('media_libraries')->insert([
            'key' => 'default',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('media_folders', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            // Deleting a folder moves its contents up first (DeleteMediaFolder); this is a backstop.
            $table->foreignId('parent_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table): void {
            $table->id();

            // spatie/laravel-medialibrary's columns.
            $table->morphs('model');
            $table->uuid()->nullable()->unique();
            $table->string('collection_name');
            $table->string('name');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->string('disk');
            $table->string('conversions_disk')->nullable();
            $table->unsignedBigInteger('size');
            $table->json('manipulations');
            $table->json('custom_properties');
            $table->json('generated_conversions');
            $table->json('responsive_images');
            $table->unsignedInteger('order_column')->nullable()->index();

            // The library's own.
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('alt', 255)->nullable();
            $table->text('caption')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->nullableTimestamps();

            $table->index(['folder_id', 'created_at']);
            $table->index('mime_type');
        });

        // A chunked upload in progress; its bytes are in storage/app/private/media-chunks.
        Schema::create('media_uploads', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->unsignedBigInteger('size');
            $table->unsignedBigInteger('received')->default(0);
            $table->unsignedInteger('chunk_size');
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_uploads');
        Schema::dropIfExists('media');
        Schema::dropIfExists('media_folders');
        Schema::dropIfExists('media_libraries');
    }
};
