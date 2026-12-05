<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * The content migrations, newest first (the order they roll back in).
 *
 * @return list<string>
 */
function contentMigrations(): array
{
    return [
        database_path('migrations/2026_12_06_100100_create_seo_meta_table.php'),
        database_path('migrations/2026_12_06_100000_add_position_to_terms_table.php'),
        database_path('migrations/2026_12_05_100000_create_entry_autosaves_table.php'),
        database_path('migrations/2026_12_02_100200_create_entry_term_table.php'),
        database_path('migrations/2026_12_02_100100_create_taxonomies_and_terms_tables.php'),
        database_path('migrations/2026_12_02_100000_create_entries_table.php'),
    ];
}

function migration(string $file): Migration
{
    /** @var Migration $migration */
    $migration = require $file;

    return $migration;
}

/**
 * @param  list<string>  $columns
 * @return list<string> index names of a table that cover exactly these columns, in order
 */
function indexesOn(string $table, array $columns, bool $unique = false): array
{
    return array_values(array_map(
        fn (array $index): string => $index['name'],
        array_filter(
            Schema::getIndexes($table),
            fn (array $index): bool => $index['columns'] === $columns && (! $unique || $index['unique']),
        ),
    ));
}

it('creates the content tables with their columns', function (): void {
    expect(Schema::hasColumns('entries', [
        'id', 'type', 'locale', 'title', 'slug', 'status', 'content', 'fields', 'excerpt',
        'author_id', 'parent_id', 'template', 'published_at', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('taxonomies', ['id', 'key', 'name', 'hierarchical']))->toBeTrue()
        ->and(Schema::hasColumns('terms', ['id', 'taxonomy_id', 'parent_id', 'name', 'slug', 'description', 'position']))->toBeTrue()
        ->and(Schema::hasColumns('seo_meta', [
            'id', 'seoable_type', 'seoable_id', 'title', 'description', 'canonical', 'robots', 'og_image_id', 'schema',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('entry_term', ['entry_id', 'term_id']))->toBeTrue()
        ->and(Schema::hasColumns('entry_autosaves', [
            'id', 'entry_id', 'user_id', 'title', 'slug', 'excerpt', 'content', 'fields', 'terms', 'created_at', 'updated_at',
        ]))->toBeTrue();
});

it('indexes slugs, the public listing query and every foreign key', function (): void {
    expect(indexesOn('entries', ['type', 'locale', 'slug'], unique: true))->not->toBeEmpty()
        ->and(indexesOn('entries', ['type', 'status', 'published_at']))->not->toBeEmpty()
        ->and(indexesOn('entries', ['author_id']))->not->toBeEmpty()
        ->and(indexesOn('entries', ['parent_id']))->not->toBeEmpty()
        ->and(indexesOn('taxonomies', ['key'], unique: true))->not->toBeEmpty()
        ->and(indexesOn('terms', ['taxonomy_id', 'slug'], unique: true))->not->toBeEmpty()
        ->and(indexesOn('terms', ['taxonomy_id']))->not->toBeEmpty()
        ->and(indexesOn('terms', ['parent_id']))->not->toBeEmpty()
        ->and(indexesOn('entry_term', ['entry_id', 'term_id'], unique: true))->not->toBeEmpty()
        ->and(indexesOn('entry_term', ['term_id']))->not->toBeEmpty()
        ->and(indexesOn('entry_autosaves', ['entry_id', 'user_id'], unique: true))->not->toBeEmpty()
        ->and(indexesOn('entry_autosaves', ['user_id']))->not->toBeEmpty();
});

it('rolls the content migrations back and runs them again', function (): void {
    foreach (contentMigrations() as $file) {
        migration($file)->down();
    }

    expect(Schema::hasTable('seo_meta'))->toBeFalse()
        ->and(Schema::hasTable('entry_autosaves'))->toBeFalse()
        ->and(Schema::hasTable('entry_term'))->toBeFalse()
        ->and(Schema::hasTable('terms'))->toBeFalse()
        ->and(Schema::hasTable('taxonomies'))->toBeFalse()
        ->and(Schema::hasTable('entries'))->toBeFalse();

    foreach (array_reverse(contentMigrations()) as $file) {
        migration($file)->up();
    }

    expect(Schema::hasTable('entries'))->toBeTrue()
        ->and(Schema::hasTable('taxonomies'))->toBeTrue()
        ->and(Schema::hasTable('terms'))->toBeTrue()
        ->and(Schema::hasTable('entry_term'))->toBeTrue()
        ->and(Schema::hasTable('entry_autosaves'))->toBeTrue()
        ->and(Schema::hasTable('seo_meta'))->toBeTrue()
        ->and(Schema::hasColumn('terms', 'position'))->toBeTrue();
});

it('rolls back cleanly through artisan too', function (): void {
    $this->artisan('migrate:rollback', ['--step' => 6])->assertSuccessful();
    expect(Schema::hasTable('entries'))->toBeFalse()
        ->and(Schema::hasTable('users'))->toBeTrue();

    $this->artisan('migrate')->assertSuccessful();
    expect(Schema::hasTable('entries'))->toBeTrue();
});
