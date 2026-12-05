<?php

declare(strict_types=1);

namespace App\Core\Content\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Where an autosave went: into the entry itself (drafts) or the user's copy (published, scheduled). */
#[TypeScript]
enum AutosaveTarget: string
{
    case Entry = 'entry';
    case Copy = 'copy';
}
