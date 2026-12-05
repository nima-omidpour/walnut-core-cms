<?php

declare(strict_types=1);

namespace App\Core\Seo;

use App\Core\Seo\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** A model with search engine settings in seo_meta (terms now; entries with task 1.16). */
interface HasSeoMeta
{
    /**
     * @return MorphOne<SeoMeta, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function seo(): MorphOne;
}
