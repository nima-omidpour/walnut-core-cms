<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entry_term', function (Blueprint $table): void {
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('term_id')->index()->constrained('terms')->cascadeOnDelete();

            // The primary key also serves "terms of an entry"; term_id has its own index for
            // "entries in a term" (archives).
            $table->primary(['entry_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entry_term');
    }
};
