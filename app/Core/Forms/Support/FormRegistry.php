<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

use Closure;
use LogicException;

/**
 * The forms declared in code. A module registers its own in its service provider:
 *
 *     $this->app->make(FormRegistry::class)->register('golden.consultation', fn () => new RegisteredForm(...));
 *
 * The definition is built when first needed, so its labels are in the request's language.
 */
final class FormRegistry
{
    /** @var array<string, Closure(): RegisteredForm> */
    private array $builders = [];

    /** @var array<string, RegisteredForm> */
    private array $built = [];

    /** @param  Closure(): RegisteredForm  $form */
    public function register(string $key, Closure $form): void
    {
        if (isset($this->builders[$key])) {
            throw new LogicException(sprintf('Form "%s" is already registered.', $key));
        }

        $this->builders[$key] = $form;
    }

    public function find(string $key): ?RegisteredForm
    {
        if (! isset($this->builders[$key])) {
            return null;
        }

        return $this->built[$key] ??= ($this->builders[$key])();
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->builders);
    }
}
