<?php

use App\Core\Hooks\CoreHooks;

/**
 * @return list<string> hook names from the "Core hooks" table in docs/10-hooks.md
 */
function documentedCoreHooks(): array
{
    $doc = (string) file_get_contents(dirname(__DIR__, 3).'/claude-code-docs/docs/10-hooks.md');
    $section = substr($doc, (int) strpos($doc, '## Core hooks'));
    preg_match_all('/^\| `([a-z0-9_.]+)` \|/m', $section, $matches);

    return $matches[1];
}

function appSource(): string
{
    $source = '';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 3).'/app'));

    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $source .= file_get_contents($file->getPathname())."\n";
        }
    }

    return $source;
}

it('documents exactly the hooks listed in CoreHooks', function () {
    $documented = documentedCoreHooks();
    $declared = array_values(CoreHooks::all());
    sort($documented);
    sort($declared);

    expect($documented)->not->toBeEmpty()->toBe($declared);
});

it('fires every documented core hook somewhere in the app', function () {
    $source = appSource();

    foreach (CoreHooks::all() as $constant => $hook) {
        expect(preg_match('/(doAction|applyFilters)\(\s*CoreHooks::'.$constant.'\b/', $source))
            ->toBe(1, "Core hook {$hook} (CoreHooks::{$constant}) is documented but never fired.");
    }
});

it('fires core hooks only through CoreHooks constants', function () {
    preg_match_all('/(doAction|applyFilters)\(\s*[\'"]([^\'"]+)/', appSource(), $matches);

    expect($matches[2])->toBe([], 'Use a CoreHooks constant (and document it) instead of a string literal.');
});
