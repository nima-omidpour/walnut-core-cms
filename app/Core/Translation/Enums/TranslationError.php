<?php

declare(strict_types=1);

namespace App\Core\Translation\Enums;

/** Why the translation service could not translate. */
enum TranslationError: string
{
    case Setup = 'setup';
    case Key = 'key';
    case Credit = 'credit';
    case Model = 'model';
    case Limit = 'limit';
    case Unavailable = 'unavailable';
    case Answer = 'answer';
    case Copy = 'copy';
    case Save = 'save';

    /** Worth trying again on its own after a short wait. */
    public function isTemporary(): bool
    {
        return in_array($this, [self::Limit, self::Unavailable, self::Answer], true);
    }

    public function message(): string
    {
        return match ($this) {
            self::Setup => __('Automatic translation is not set up. Fill in its settings first.'),
            self::Key => __('The translation service did not accept the key.'),
            self::Credit => __('The account at the translation service has no credit left.'),
            self::Model => __('The translation service does not know this address or model name.'),
            self::Limit => __('The translation service is busy or its limit is reached. Try again later.'),
            self::Unavailable => __('The translation service did not answer. Try again later.'),
            self::Answer => __('The translation service gave an answer that could not be used. Try again, or choose another model.'),
            self::Copy => __('You have unsaved changes of this translation. Open it, save or discard them, then try again.'),
            self::Save => __('The translated text could not be saved. Open the translation and check it.'),
        };
    }
}
