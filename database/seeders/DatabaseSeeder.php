<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Roles, permissions and the built-in taxonomies. No default users, because a seeded account
     * with a known password would be a back door (the installer creates the first Super Admin),
     * and no sample content (DemoContentSeeder, run by hand, has that).
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(ContentSeeder::class);
    }
}
