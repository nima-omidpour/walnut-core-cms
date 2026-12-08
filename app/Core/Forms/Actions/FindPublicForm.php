<?php

declare(strict_types=1);

namespace App\Core\Forms\Actions;

use App\Core\Forms\Models\Form;
use App\Core\Forms\Support\FormRegistry;
use App\Core\Forms\Support\PublicForm;
use Illuminate\Database\UniqueConstraintViolationException;

/** The form a visitor can send, by id or by a module's key; null when there is none. */
final class FindPublicForm
{
    /** @var array<string, PublicForm|null> */
    private array $found = [];

    public function __construct(private readonly FormRegistry $registry) {}

    public function byId(int $id): ?PublicForm
    {
        return $this->found["id:{$id}"] ??= $this->wrap(Form::query()->find($id));
    }

    /** A form declared in code. Its row is made the first time it is needed. */
    public function byKey(string $key): ?PublicForm
    {
        return $this->found["key:{$key}"] ??= $this->wrap($this->row($key));
    }

    /** The row of a registered form, or null when no module declares the key. */
    public function row(string $key): ?Form
    {
        $registered = $this->registry->find($key);
        if ($registered === null) {
            return null;
        }

        $existing = Form::query()->where('key', $key)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            return Form::query()->create([
                'key' => $key,
                'name' => $registered->name,
                'fields' => array_map(fn ($field) => $field->toArray(), $registered->fields),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Another request made it first.
            return Form::query()->where('key', $key)->first();
        }
    }

    private function wrap(?Form $form): ?PublicForm
    {
        return $form !== null && $form->isAvailable() ? new PublicForm($form) : null;
    }
}
