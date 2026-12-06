<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\PageTemplate;

/**
 * Deletes a page template (task 3.3). Entries made from it are copies and stay as they are.
 */
final class DeletePageTemplate
{
    public function handle(PageTemplate $item): void
    {
        $item->delete();
    }
}
