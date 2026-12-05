<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Redirects and the 404 log (task 1.17, docs/03). Paths are stored decoded (`/blog/نوشته`),
| with a leading slash and without the query string. On MySQL and MariaDB they compare byte for
| byte, so `/About` and `/about` stay two addresses, as they are on the public site.
*/
return new class extends Migration
{
    public function up(): void
    {
        $binary = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        Schema::create('redirects', function (Blueprint $table) use ($binary): void {
            $table->id();
            $from = $table->string('from_path', 500)->unique();
            if ($binary) {
                $from->collation('utf8mb4_bin');
            }
            // A path of this site (with an optional query) or an http(s) address.
            $to = $table->string('to_path', 2048);
            if ($binary) {
                $to->collation('utf8mb4_bin');
            }
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });

        Schema::create('not_found_log', function (Blueprint $table) use ($binary): void {
            $table->id();
            $path = $table->string('path', 500)->unique();
            if ($binary) {
                $path->collation('utf8mb4_bin');
            }
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('last_seen_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_log');
        Schema::dropIfExists('redirects');
    }
};
