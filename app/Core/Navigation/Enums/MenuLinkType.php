<?php

declare(strict_types=1);

namespace App\Core\Navigation\Enums;

/** What a menu item points at: an entry of this site (kept by id) or a typed-in URL. */
enum MenuLinkType: string
{
    case Entry = 'entry';
    case Url = 'url';
}
