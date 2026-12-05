<?php

declare(strict_types=1);

namespace App\Core\Content\Policies;

use App\Core\Content\Models\Term;
use App\Models\User;

/**
 * Terms: anyone who reads entries may read them (the editor's pickers); adding, changing,
 * moving and deleting them needs `content.terms`.
 */
final class TermPolicy
{
    public function view(User $actor, Term $term): bool
    {
        return $actor->checkPermissionTo('content.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('content.terms');
    }

    public function update(User $actor, Term $term): bool
    {
        return $actor->checkPermissionTo('content.terms');
    }

    public function delete(User $actor, Term $term): bool
    {
        return $actor->checkPermissionTo('content.terms');
    }
}
