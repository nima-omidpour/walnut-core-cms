<?php

declare(strict_types=1);

use App\Providers\TypeScriptTransformerServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfig;

/**
 * Generates the TypeScript types into a temporary directory and returns the file's contents.
 */
function generateTypes(): string
{
    $directory = storage_path('framework/testing/types-'.bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($directory);

    try {
        config()->set('walnut.typescript_output', $directory);
        app()->forgetInstance(TypeScriptTransformerConfig::class);

        expect(Artisan::call('typescript:transform'))->toBe(0);

        return File::get($directory.'/'.TypeScriptTransformerServiceProvider::OUTPUT_FILE);
    } finally {
        File::deleteDirectory($directory);
    }
}

function committedTypes(): string
{
    return File::get(resource_path(
        TypeScriptTransformerServiceProvider::OUTPUT_DIRECTORY.'/'.TypeScriptTransformerServiceProvider::OUTPUT_FILE,
    ));
}

it('keeps the committed generated.ts in sync with the PHP Data classes', function (): void {
    expect(generateTypes())->toBe(
        committedTypes(),
        'resources/admin/src/types/generated.ts is out of date. Run `php artisan typescript:transform` and commit the result.',
    );
});

it('includes every admin API Data class', function (): void {
    $types = committedTypes();

    foreach (['CurrentUserData', 'UserData', 'RoleData', 'RoleSummaryData'] as $type) {
        expect($types)->toContain("export type {$type} = {");
    }
});

it('notices when a Data class changes', function (): void {
    $class = 'App\\Core\\Users\\Data\\TypesDriftProbeData';
    $path = app_path('Core/Users/Data/TypesDriftProbeData.php');

    File::put($path, <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace App\Core\Users\Data;

        use Spatie\LaravelData\Data;
        use Spatie\TypeScriptTransformer\Attributes\TypeScript;

        #[TypeScript]
        final class TypesDriftProbeData extends Data
        {
            public function __construct(public string $probe) {}
        }
        PHP);

    try {
        require_once $path;
        expect(class_exists($class))->toBeTrue();

        $generated = generateTypes();

        expect($generated)->toContain('export type TypesDriftProbeData = {')
            ->and($generated)->not->toBe(committedTypes());
    } finally {
        File::delete($path);
    }
});
