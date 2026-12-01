<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function table(): string
    {
        return (string) config('permission.table_names.roles', 'roles');
    }

    public function up(): void
    {
        Schema::table($this->table(), function (Blueprint $table) {
            // Rank used for "higher role" checks: a user cannot manage users or roles above their own level.
            $table->unsignedSmallInteger('level')->default(1);
            // System roles (Super Admin, Admin, Editor, Author) cannot be renamed or deleted.
            $table->boolean('is_system')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table($this->table(), function (Blueprint $table) {
            $table->dropColumn(['level', 'is_system']);
        });
    }
};
