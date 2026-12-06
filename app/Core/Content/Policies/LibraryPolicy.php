<?php

declare(strict_types=1);

namespace App\Core\Content\Policies;

use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
use App\Models\User;

/**
 * The content library (task 3.3): reusable blocks and page templates. It uses the entry
 * permissions: `content.view` to list and read, `content.create` to add, `content.update_any`
 * to change or delete (a reusable block changes every page that uses it, so it is not an
 * author's own work). Registered for both models.
 */
final class LibraryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('content.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('content.create');
    }

    public function update(User $actor, ReusableBlock|PageTemplate $item): bool
    {
        return $actor->checkPermissionTo('content.update_any');
    }

    public function delete(User $actor, ReusableBlock|PageTemplate $item): bool
    {
        return $actor->checkPermissionTo('content.update_any');
    }
}
