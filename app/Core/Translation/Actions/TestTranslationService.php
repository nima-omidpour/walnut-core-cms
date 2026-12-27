<?php

declare(strict_types=1);

namespace App\Core\Translation\Actions;

use App\Core\I18n\Locale;
use App\Core\Translation\Contracts\Translator;
use App\Core\Translation\Exceptions\TranslationFailed;

/** Translates one short sentence with the saved settings, to show that they work. */
final class TestTranslationService
{
    private const SENTENCES = [
        'fa' => 'به سایت ما خوش آمدید.',
        'ar' => 'مرحبًا بكم في موقعنا.',
        'en' => 'Welcome to our website.',
    ];

    public function __construct(private readonly Translator $translator) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function handle(): array
    {
        $from = Locale::default();
        $to = $from === Locale::En ? Locale::Ar : Locale::En;

        try {
            $answer = $this->translator->translate([['text' => self::SENTENCES[$from->value], 'max' => null]], $from, $to);
        } catch (TranslationFailed $e) {
            return ['ok' => false, 'message' => $e->error->message()];
        }

        return isset($answer[0]) && trim($answer[0]) !== ''
            ? ['ok' => true, 'message' => mb_strimwidth(trim($answer[0]), 0, 200, '…')]
            : ['ok' => false, 'message' => __('The translation service gave an answer that could not be used. Try again, or choose another model.')];
    }
}
