<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Normalised Iranian mobile (09xxxxxxxxx); login works with email or mobile.
            $table->string('mobile', 20)->nullable()->unique()->after('email');
            $table->string('locale', 10)->default('fa')->after('mobile');
            $table->timestamp('password_changed_at')->nullable()->after('password');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['mobile']);
            $table->dropColumn(['mobile', 'locale', 'password_changed_at', 'last_login_at', 'last_login_ip']);
        });
    }
};
