<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Models\Form;
use App\Core\I18n\SiteRoutes;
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
        return route(SiteRoutes::name('forms.submit'), ['form' => $this->form->id], false);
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

    public function captchaEnabled(): bool
    {
        return $this->form->captchaEnabled();
    }

    /**
     * A fresh security question, or null when this form does not ask one. A theme with its own
     * design draws `expression` and a `FormCaptcha::ANSWER` input, and sends `token` back as the
     * hidden `FormCaptcha::TOKEN` field.
     *
     * @return array{expression: string, token: string}|null
     */
    public function captcha(): ?array
    {
        return $this->captchaEnabled() ? FormCaptcha::make($this->form->id) : null;
    }

    /** The question as the core's own view draws it (nothing when the form does not ask one). */
    public function captchaFields(?string $id = null, ?string $error = null): HtmlString
    {
        $challenge = $this->captcha();
        if ($challenge === null) {
            return new HtmlString('');
        }

        $id ??= 'form-'.$this->form->id.'-captcha';

        return new HtmlString(sprintf(
            '<div class="form__field form__field--full form__captcha">'
            .'<label class="form__label" for="%1$s">%2$s <bdi dir="ltr" data-captcha-expression>%3$s</bdi> %4$s <span aria-hidden="true">*</span></label>'
            .'<input type="hidden" name="%5$s" value="%6$s">'
            .'<input id="%1$s" type="text" name="%7$s" value="" dir="ltr" inputmode="numeric" autocomplete="off" maxlength="3" required%8$s>'
            .'%9$s</div>',
            e($id),
            e(__('Security question:')),
            e($challenge['expression']),
            e(__('equals?')),
            FormCaptcha::TOKEN,
            e($challenge['token']),
            FormCaptcha::ANSWER,
            $error === null ? '' : sprintf(' aria-invalid="true" aria-describedby="%s-error"', e($id)),
            $error === null ? '' : sprintf('<p class="form__error" id="%s-error">%s</p>', e($id), e($error)),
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
