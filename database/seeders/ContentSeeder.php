<?php

namespace Database\Seeders;

use App\Core\Content\Actions\SeedDefaultTaxonomies;
use Illuminate\Database\Seeder;

/**
 * What every site needs: the built-in taxonomies. No sample content. Safe to run more than once.
 */
class ContentSeeder extends Seeder
{
    public function run(SeedDefaultTaxonomies $seedDefaultTaxonomies): void
    {
        $seedDefaultTaxonomies->handle();
    }
}
