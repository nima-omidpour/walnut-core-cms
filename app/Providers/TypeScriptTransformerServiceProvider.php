<?php

declare(strict_types=1);

namespace App\Providers;

use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\Transformers\AttributedClassTransformer;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;
use Spatie\TypeScriptTransformer\Writers\FlatModuleWriter;

/**
 * `php artisan typescript:transform` writes resources/admin/src/types/generated.ts from every
 * class marked #[TypeScript] (laravel-data classes and enums) under app/. Never edit that file
 * by hand; a test fails when it is out of date.
 */
final class TypeScriptTransformerServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    public const OUTPUT_DIRECTORY = 'admin/src/types';

    public const OUTPUT_FILE = 'generated.ts';

    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension)
            ->transformer(AttributedClassTransformer::class)
            ->transformer(EnumTransformer::class)
            ->transformDirectories(app_path())
            // Overridable so the drift test can generate into a temporary directory and compare.
            ->outputDirectory((string) config('walnut.typescript_output', resource_path(self::OUTPUT_DIRECTORY)))
            ->writer(new FlatModuleWriter(self::OUTPUT_FILE))
            ->withoutManifest();
    }
}
