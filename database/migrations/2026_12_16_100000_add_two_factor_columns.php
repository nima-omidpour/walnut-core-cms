<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Two-factor authentication (task 3.6, ADR 0015).
*/
return new class extends Migration
{
    private function roles(): string
    {
        return (string) config('permission.table_names.roles', 'roles');
    }

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Both use the `encrypted` cast (APP_KEY); the recovery codes are a JSON list.
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            // Null while a setup is started but not yet confirmed with a code.
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            // The 30-second time step of the last accepted code: a code is never accepted twice.
            $table->unsignedBigInteger('two_factor_last_used_step')->nullable()->after('two_factor_confirmed_at');
        });

        Schema::table($this->roles(), function (Blueprint $table) {
            // Members of the role must set up two-factor authentication before using the admin.
            $table->boolean('requires_two_factor')->default(false)->after('is_system');
        });

        // Required for Super Admin and Admin by default (docs/07). Fresh installs get it from
        // SeedDefaultRoles, which runs after this.
        DB::table($this->roles())
            ->whereIn('name', ['Super Admin', 'Admin'])
            ->update(['requires_two_factor' => true]);
    }

    public function down(): void
    {
        Schema::table($this->roles(), function (Blueprint $table) {
            $table->dropColumn('requires_two_factor');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'two_factor_last_used_step',
            ]);
        });
    }
};
