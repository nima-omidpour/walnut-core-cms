<?php

declare(strict_types=1);

namespace App\Core\System\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The end of one log file, with secrets removed. */
#[TypeScript]
final class LogData extends Data
{
    /**
     * @param  list<string>  $files  every log file, newest first
     * @param  list<string>  $lines  oldest first
     * @param  bool  $truncated  older lines of this file are not included
     */
    public function __construct(
        public ?string $file,
        public array $files,
        public array $lines,
        public bool $truncated,
    ) {}
}
