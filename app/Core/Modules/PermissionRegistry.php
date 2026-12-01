<?php

declare(strict_types=1);

namespace App\Core\Modules;

/**
 * Permissions declared by loaded modules ("module.action").
 *
 * This is the in-memory source of truth for which permissions exist. Task 0.8 syncs it to
 * the spatie/laravel-permission tables.
 */
final class PermissionRegistry
{
    /** @var array<string, list<string>> module name => permissions */
    private array $permissions = [];

    /**
     * @param  list<string>  $permissions
     */
    public function register(string $module, array $permissions): void
    {
        $merged = array_values(array_unique([...($this->permissions[$module] ?? []), ...$permissions]));
        sort($merged);

        $this->permissions[$module] = $merged;
    }

    /**
     * @return array<string, list<string>> module name => permissions
     */
    public function byModule(): array
    {
        return $this->permissions;
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        $all = array_merge(...array_values($this->permissions));
        sort($all);

        return $all;
    }

    public function has(string $permission): bool
    {
        return in_array($permission, $this->all(), true);
    }
}
