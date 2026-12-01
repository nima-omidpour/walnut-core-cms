<?php

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingType;

it('casts values to the setting type', function (SettingType $type, mixed $input, mixed $expected) {
    expect($type->cast($input))->toBe($expected);
})->with([
    'string from int' => [SettingType::String, 42, '42'],
    'string stays string' => [SettingType::String, 'hello', 'hello'],
    'integer from string' => [SettingType::Integer, '15', 15],
    'integer from float' => [SettingType::Integer, 7.0, 7],
    'float from string' => [SettingType::Float, '1.5', 1.5],
    'boolean from "1"' => [SettingType::Boolean, '1', true],
    'boolean from "on"' => [SettingType::Boolean, 'on', true],
    'boolean from "0"' => [SettingType::Boolean, '0', false],
    'boolean from false' => [SettingType::Boolean, false, false],
    'array stays array' => [SettingType::Array, ['a' => 1], ['a' => 1]],
    'array from scalar' => [SettingType::Array, 'x', []],
]);

it('keeps null as null for every type', function (SettingType $type) {
    expect($type->cast(null))->toBeNull();
})->with(SettingType::cases());

it('builds validation rules with the type rule first', function () {
    $definition = SettingDefinition::integer(10, ['min:1', 'max:100']);

    expect($definition->validationRules())->toBe(['integer', 'min:1', 'max:100']);
});

it('only allows string settings to be secrets', function () {
    expect(fn () => new SettingDefinition(SettingType::Integer, secret: true))
        ->toThrow(InvalidArgumentException::class, 'Only string settings can be secrets.');

    expect(SettingDefinition::string(secret: true)->secret)->toBeTrue();
});

it('uses sensible defaults from the helper constructors', function () {
    expect(SettingDefinition::boolean()->default)->toBeFalse()
        ->and(SettingDefinition::array()->default)->toBe([])
        ->and(SettingDefinition::string()->default)->toBeNull()
        ->and(SettingDefinition::integer(5)->default)->toBe(5);
});
