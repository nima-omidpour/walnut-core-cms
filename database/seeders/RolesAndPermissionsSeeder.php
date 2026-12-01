<?php

namespace Database\Seeders;

use App\Core\Users\Actions\SeedDefaultRoles;
use Illuminate\Database\Seeder;

/**
 * Creates the Super Admin, Admin, Editor and Author roles and their default permissions.
 * Safe to run more than once.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(SeedDefaultRoles $seedDefaultRoles): void
    {
        $seedDefaultRoles->handle();
    }
}
