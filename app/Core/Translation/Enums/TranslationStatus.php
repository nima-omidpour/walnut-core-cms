<?php

declare(strict_types=1);

namespace App\Core\Translation\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Where an automatic translation is. */
#[TypeScript]
enum TranslationStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Failed = 'failed';

    /** The published page is untouched; the new text is the requester's unsaved copy. */
    case Ready = 'ready';
}
