<?php

declare(strict_types=1);

namespace App\Core\Content\Enums;

/**
 * The built-in content types. All live in the one `entries` table (docs/03). Custom types
 * declared by modules come with the content type registry, which will replace this cast.
 */
enum EntryType: string
{
    case Page = 'page';
    case Post = 'post';

    /** Pages form a tree (parent_id); posts are a flat, dated stream. */
    public function isHierarchical(): bool
    {
        return $this === self::Page;
    }
}
