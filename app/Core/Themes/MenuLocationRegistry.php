<?php

declare(strict_types=1);

namespace App\Core\Themes;

/**
 * The menu locations the active theme offers (`primary`, `footer`, ...), key => label. The menu
 * builder (Navigation module) lists these so editors can assign a menu to each.
 */
final class MenuLocationRegistry
{
    /** @var array<string, string> */
    private array $locations = [];

    /**
     * @param  array<string, string>  $locations
     */
    public function replace(array $locations): void
    {
        $this->locations = $locations;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->locations;
    }

    public function has(string $location): bool
    {
        return array_key_exists($location, $this->locations);
    }

    public function label(string $location): ?string
    {
        return $this->locations[$location] ?? null;
    }
}
