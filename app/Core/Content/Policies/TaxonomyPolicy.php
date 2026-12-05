<?php

declare(strict_types=1);

namespace App\Core\Content\Policies;

use App\Core\Content\Models\Taxonomy;
use App\Models\User;

/**
 * Taxonomies (categories, tags and custom ones): anyone who reads entries sees them; managing
 * them needs `content.terms` (Admin and Editor by default). Whether a built-in taxonomy may be
 * deleted is a state rule, checked by DeleteTaxonomy (422), not here.
 */
final class TaxonomyPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('content.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('content.terms');
    }

    public function update(User $actor, Taxonomy $taxonomy): bool
    {
        return $actor->checkPermissionTo('content.terms');
    }

    public function delete(User $actor, Taxonomy $taxonomy): bool
    {
        return $actor->checkPermissionTo('content.terms');
    }
}
