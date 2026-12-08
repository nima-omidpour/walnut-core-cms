<?php

use App\Core\Users\Actions\SyncPermissions;
use App\Core\Users\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            // Set for a form a module declares in code ("golden.consultation"); null for one
            // built in the admin.
            $table->string('key', 100)->nullable()->unique();
            $table->string('name', 190);
            $table->json('fields');
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained()->cascadeOnDelete();
            // What was sent, with the labels of that moment: [{name, label, type, value}].
            $table->json('data');
            // Attachments on the private disk: [{label, name, path, mime, size}].
            $table->json('files')->nullable();
            $table->string('source', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['form_id', 'created_at']);
            $table->index(['form_id', 'read_at']);
            $table->index('created_at');
        });

        // On an installed site the new permissions go to the roles that get them by default. A
        // fresh install gets them from SeedDefaultRoles, which runs after the migrations.
        if (Role::query()->exists()) {
            app(SyncPermissions::class)->handle();

            foreach (['Admin' => ['forms.view', 'forms.manage'], 'Editor' => ['forms.view']] as $role => $permissions) {
                Role::query()->where('name', $role)->first()?->givePermissionTo(
                    Permission::query()->whereIn('name', $permissions)->get(),
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('forms');
    }
};
