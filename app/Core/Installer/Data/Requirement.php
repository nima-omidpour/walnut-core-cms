<?php

declare(strict_types=1);

namespace App\Core\Installer\Data;

/** One line of the installer's requirements check. */
final readonly class Requirement
{
    public function __construct(
        public string $group,
        public string $label,
        public bool $passed,
        public string $detail = '',
    ) {}
}
