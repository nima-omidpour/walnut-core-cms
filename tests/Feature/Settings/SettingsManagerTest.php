<?php

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\Facades\Hook;
use App\Core\Modules\ModuleKernel;
use App\Core\Settings\Exceptions\SettingsException;
use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingRecord;
use App\Core\Settings\SettingsGroup;
use App\Core\Settings\SettingsManager;
use App\Core\Settings\SettingsRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

final class MailSettingsFixture extends SettingsGroup
{
    public static function name(): string
    {
        return 'mail';
    }

    public static function definitions(): array
    {
        return [
            'from_name' => SettingDefinition::string('Walnut', ['required', 'max:50']),
            'port' => SettingDefinition::integer(25, ['between:1,65535']),
            'ratio' => SettingDefinition::float(1.5, ['min:0']),
            'enabled' => SettingDefinition::boolean(false),
            'recipients' => SettingDefinition::array([], ['max:5']),
            'smtp_password' => SettingDefinition::string(null, ['nullable', 'max:100'], secret: true),
        ];
    }
}

beforeEach(function () {
    app(SettingsRegistry::class)->register(MailSettingsFixture::class);
    Cache::flush();
});

function settings(): SettingsManager
{
    return app(SettingsManager::class);
}

it('returns defaults when nothing is stored', function () {
    expect(settings()->all('mail'))->toBe([
        'from_name' => 'Walnut',
        'port' => 25,
        'ratio' => 1.5,
        'enabled' => false,
        'recipients' => [],
        'smtp_password' => null,
    ])
        ->and(settings()->get('general', 'site_name'))->toBe('Walnut')
        ->and(settings()->get('general', 'tagline'))->toBeNull();
});

it('stores values and returns them with the right types', function () {
    $changed = settings()->update('mail', [
        'from_name' => 'Shop',
        'port' => '587',
        'ratio' => '2.25',
        'enabled' => '1',
        'recipients' => ['a@example.com', 'b@example.com'],
    ]);

    expect($changed)->toBe(['from_name', 'port', 'ratio', 'enabled', 'recipients'])
        ->and(settings()->all('mail'))->toMatchArray([
            'from_name' => 'Shop',
            'port' => 587,
            'ratio' => 2.25,
            'enabled' => true,
            'recipients' => ['a@example.com', 'b@example.com'],
        ]);
});

it('keeps unrelated settings when updating some of them', function () {
    settings()->update('mail', ['from_name' => 'Shop', 'port' => 587]);
    settings()->update('mail', ['port' => 2525]);

    expect(settings()->get('mail', 'from_name'))->toBe('Shop')
        ->and(settings()->get('mail', 'port'))->toBe(2525);
});

it('rejects bad values and saves nothing', function (array $values, string $invalidKey) {
    expect(fn () => settings()->update('mail', ['from_name' => 'Valid', ...$values]))
        ->toThrow(ValidationException::class);

    try {
        settings()->update('mail', ['from_name' => 'Valid', ...$values]);
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe([$invalidKey]);
    }

    expect(SettingRecord::query()->count())->toBe(0);
})->with([
    'wrong type' => [['port' => 'abc'], 'port'],
    'out of range' => [['port' => 70000], 'port'],
    'too long' => [['from_name' => str_repeat('x', 51)], 'from_name'],
    'not an array' => [['recipients' => 'a@example.com'], 'recipients'],
    'too many items' => [['recipients' => range(1, 6)], 'recipients'],
    'not a boolean' => [['enabled' => 'maybe'], 'enabled'],
    'required is empty' => [['from_name' => ''], 'from_name'],
]);

it('rejects unknown groups and keys', function () {
    expect(fn () => settings()->get('nope', 'x'))->toThrow(SettingsException::class, 'Unknown settings group')
        ->and(fn () => settings()->get('mail', 'nope'))->toThrow(SettingsException::class, 'Unknown setting "mail.nope"')
        ->and(fn () => settings()->update('mail', ['nope' => 1]))->toThrow(SettingsException::class, 'Unknown setting "mail.nope"');
});

it('does not write when the value is unchanged', function () {
    settings()->update('mail', ['port' => 587]);

    expect(settings()->update('mail', ['port' => 587]))->toBe([])
        ->and(settings()->update('mail', ['port' => 588]))->toBe(['port']);
});

it('caches a group and reads it with a single query', function () {
    settings()->update('mail', ['port' => 587]);
    Cache::flush();

    DB::enableQueryLog();
    settings()->get('mail', 'port');
    settings()->get('mail', 'from_name');
    settings()->all('mail');

    expect(DB::getQueryLog())->toHaveCount(1);
});

it('clears the cache when settings are updated', function () {
    settings()->update('mail', ['port' => 587]);
    expect(settings()->get('mail', 'port'))->toBe(587)
        ->and(Cache::has(SettingsManager::CACHE_KEY))->toBeTrue();

    settings()->update('mail', ['port' => 2525]);

    expect(Cache::has(SettingsManager::CACHE_KEY))->toBeFalse()
        ->and(settings()->get('mail', 'port'))->toBe(2525);
});

it('keeps the cache when an update changes nothing', function () {
    settings()->update('mail', ['port' => 587]);
    settings()->get('mail', 'port');

    settings()->update('mail', ['port' => 587]);

    expect(Cache::has(SettingsManager::CACHE_KEY))->toBeTrue();
});

it('stores secrets encrypted and never shows them publicly', function () {
    settings()->update('mail', ['smtp_password' => 'hunter2-secret']);

    $raw = SettingRecord::query()->where('key', 'smtp_password')->sole();

    expect($raw->is_secret)->toBeTrue()
        ->and($raw->getRawOriginal('value'))->not->toContain('hunter2-secret')
        ->and(settings()->get('mail', 'smtp_password'))->toBe('hunter2-secret')
        ->and(settings()->publicValues('mail')['smtp_password'])->toBe(SettingsManager::MASK)
        ->and(json_encode($raw->toArray()))->not->toContain('hunter2')
        ->and(json_encode(settings()->publicValues('mail')))->not->toContain('hunter2');
});

it('shows null for a secret that is not set', function () {
    expect(settings()->publicValues('mail')['smtp_password'])->toBeNull();
});

it('keeps a secret when it is updated with null and clears it with an empty string', function () {
    settings()->update('mail', ['smtp_password' => 'first']);

    expect(settings()->update('mail', ['smtp_password' => null, 'port' => 587]))->toBe(['port'])
        ->and(settings()->get('mail', 'smtp_password'))->toBe('first');

    expect(settings()->update('mail', ['smtp_password' => '']))->toBe(['smtp_password'])
        ->and(settings()->get('mail', 'smtp_password'))->toBeNull()
        ->and(settings()->publicValues('mail')['smtp_password'])->toBeNull();
});

it('treats a secret that cannot be decrypted as unset', function () {
    SettingRecord::query()->create([
        'group' => 'mail',
        'key' => 'smtp_password',
        'value' => 'not-a-valid-payload',
        'is_secret' => true,
    ]);

    expect(settings()->get('mail', 'smtp_password'))->toBeNull();
});

it('fires settings.updated with the group and changed keys but never values', function () {
    $fired = [];
    Hook::action(CoreHooks::SETTINGS_UPDATED, function (string $group, array $keys) use (&$fired) {
        $fired[] = [$group, $keys];
    });

    settings()->update('mail', ['port' => 587, 'smtp_password' => 'topsecret']);
    settings()->update('mail', ['port' => 587]);

    expect($fired)->toBe([['mail', ['port', 'smtp_password']]]);
});

it('lists a group registered by an enabled module', function () {
    config(['walnut.modules.path' => base_path('tests/Fixtures/Modules')]);
    $kernel = app(ModuleKernel::class);

    expect(app(SettingsRegistry::class)->has('blog'))->toBeFalse();

    $kernel->load($kernel->discover()['Blog']);

    expect(app(SettingsRegistry::class)->groups())->toHaveKeys(['general', 'blog'])
        ->and(settings()->get('blog', 'posts_per_page'))->toBe(10);

    settings()->update('blog', ['posts_per_page' => 25]);
    expect(settings()->get('blog', 'posts_per_page'))->toBe(25);
});
