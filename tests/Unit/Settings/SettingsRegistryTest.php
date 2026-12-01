<?php

use App\Core\Settings\Exceptions\SettingsException;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;
use App\Core\Settings\SettingsRegistry;

final class SeoSettingsFixture extends SettingsGroup
{
    public static function name(): string
    {
        return 'seo';
    }

    public static function definitions(): array
    {
        return ['title_suffix' => SettingDefinition::string(' | Site')];
    }
}

final class AnotherSeoSettingsFixture extends SettingsGroup
{
    public static function name(): string
    {
        return 'seo';
    }

    public static function definitions(): array
    {
        return ['other' => SettingDefinition::string()];
    }
}

final class BadNameSettingsFixture extends SettingsGroup
{
    public static function name(): string
    {
        return 'Bad-Name';
    }

    public static function definitions(): array
    {
        return ['a' => SettingDefinition::string()];
    }
}

final class BadKeySettingsFixture extends SettingsGroup
{
    public static function name(): string
    {
        return 'badkey';
    }

    public static function definitions(): array
    {
        return ['Not Snake' => SettingDefinition::string()];
    }
}

final class EmptySettingsFixture extends SettingsGroup
{
    public static function name(): string
    {
        return 'empty';
    }

    public static function definitions(): array
    {
        return [];
    }
}

it('registers groups and lists them sorted by name', function () {
    $registry = new SettingsRegistry;
    $registry->register(SeoSettingsFixture::class);
    $registry->register(GeneralSettings::class);

    expect($registry->groups())->toBe([
        'general' => GeneralSettings::class,
        'seo' => SeoSettingsFixture::class,
    ])
        ->and($registry->has('seo'))->toBeTrue()
        ->and($registry->has('missing'))->toBeFalse();
});

it('returns the definitions of a group', function () {
    $registry = new SettingsRegistry;
    $registry->register(SeoSettingsFixture::class);

    expect(array_keys($registry->definitions('seo')))->toBe(['title_suffix'])
        ->and($registry->definition('seo', 'title_suffix')->default)->toBe(' | Site');
});

it('accepts registering the same class twice', function () {
    $registry = new SettingsRegistry;
    $registry->register(SeoSettingsFixture::class);
    $registry->register(SeoSettingsFixture::class);

    expect($registry->groups())->toHaveCount(1);
});

it('refuses a second class with the same group name', function () {
    $registry = new SettingsRegistry;
    $registry->register(SeoSettingsFixture::class);

    expect(fn () => $registry->register(AnotherSeoSettingsFixture::class))
        ->toThrow(SettingsException::class, 'already registered');
});

it('refuses invalid groups', function (string $class, string $message) {
    expect(fn () => (new SettingsRegistry)->register($class))
        ->toThrow(SettingsException::class, $message);
})->with([
    'not a group' => [stdClass::class, 'is not a settings group class'],
    'bad group name' => [BadNameSettingsFixture::class, '"Bad-Name" is not a valid name'],
    'bad key' => [BadKeySettingsFixture::class, '"Not Snake" is not a valid name'],
    'no settings' => [EmptySettingsFixture::class, 'does not define any settings'],
]);

it('throws for unknown groups and keys', function () {
    $registry = new SettingsRegistry;
    $registry->register(SeoSettingsFixture::class);

    expect(fn () => $registry->definitions('nope'))->toThrow(SettingsException::class, 'Unknown settings group "nope"')
        ->and(fn () => $registry->definition('seo', 'nope'))->toThrow(SettingsException::class, 'Unknown setting "seo.nope"');
});
