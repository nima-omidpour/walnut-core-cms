<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Models\Form;
use Illuminate\Support\HtmlString;

/**
 * What a view needs to draw a form. The core's own view draws every field; a theme with a design
 * of its own writes the inputs itself and takes the address and hidden fields from here:
 *
 *     <form method="post" action="{{ $form->action() }}">
 *         {{ $form->hiddenFields() }}
 *         <input type="tel" name="phone" required>
 *
 * Add `enctype="multipart/form-data"` when it has a file field.
 */
final class PublicForm
{
    /** Left empty by people; filled by bots that fill everything. */
    public const HONEYPOT = '_website';

    public const STAMP = '_stamp';

    public function __construct(public readonly Form $form) {}

    public function id(): int
    {
        return $this->form->id;
    }

    /** @return list<FormFieldData> */
    public function fields(): array
    {
        return $this->form->definitionFields();
    }

    public function field(string $name): ?FormFieldData
    {
        foreach ($this->fields() as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    public function action(): string
    {
        return route('forms.submit', ['form' => $this->form->id], false);
    }

    /** The anti-spam fields every post must carry. */
    public function hiddenFields(?string $stamp = null): HtmlString
    {
        return new HtmlString(sprintf(
            '<input type="hidden" name="%s" value="%s">'
            .'<div style="position:absolute;inline-size:1px;block-size:1px;overflow:hidden;clip-path:inset(50%%)" aria-hidden="true">'
            .'<input type="text" name="%s" value="" tabindex="-1" autocomplete="off"></div>',
            self::STAMP,
            e($stamp ?? FormStamp::make($this->form->id)),
            self::HONEYPOT,
        ));
    }

    public function submitLabel(): string
    {
        return $this->form->submitLabel();
    }

    public function successMessage(): string
    {
        return $this->form->successMessage();
    }

    public function hasFiles(): bool
    {
        foreach ($this->fields() as $field) {
            if ($field->type->value === 'file') {
                return true;
            }
        }

        return false;
    }
}
