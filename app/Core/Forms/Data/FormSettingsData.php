<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** How a form answers and who hears about it. Null means the default wording. */
#[TypeScript]
final class FormSettingsData extends Data
{
    /** @param  list<string>  $notify */
    public function __construct(
        public ?string $submit_label,
        public ?string $success_message,
        public array $notify,
        public bool $captcha = true,
    ) {}
}
