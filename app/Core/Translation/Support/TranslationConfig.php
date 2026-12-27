<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\I18n\Locale;
use App\Core\Settings\Groups\TranslationSettings;
use App\Core\Settings\SettingsManager;

/** The translation service's settings, as they are now. */
final class TranslationConfig
{
    public function __construct(private readonly SettingsManager $settings) {}

    /** Switched on, with everything a request needs. */
    public function isReady(): bool
    {
        return $this->settings->get(TranslationSettings::name(), 'enabled') === true && $this->isComplete();
    }

    /** Has everything a request needs, switched on or not (the connection test). */
    public function isComplete(): bool
    {
        return $this->baseUrl() !== '' && $this->key() !== '' && $this->model() !== '';
    }

    public function baseUrl(): string
    {
        return rtrim($this->text('base_url'), '/');
    }

    public function key(): string
    {
        return $this->text('api_key');
    }

    public function model(): string
    {
        return $this->text('model');
    }

    public function instructions(): string
    {
        return $this->text('instructions');
    }

    public function glossary(Locale $locale): string
    {
        return $locale->isDefault() ? '' : $this->text('glossary_'.$locale->value);
    }

    /** Changes with everything that changes a translation, but the key. */
    public function fingerprint(Locale $locale): string
    {
        return sha1(implode("\0", [$locale->value, $this->baseUrl(), $this->model(), $this->instructions(), $this->glossary($locale)]));
    }

    private function text(string $key): string
    {
        $value = $this->settings->get(TranslationSettings::name(), $key);

        return is_string($value) ? trim($value) : '';
    }
}
