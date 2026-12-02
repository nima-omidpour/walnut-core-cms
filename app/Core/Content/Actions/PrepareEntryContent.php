<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Blocks\BlockValidator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns submitted blocks into what is stored (ADR 0007): older block versions are upgraded,
 * blocks without an id get one, and the result is checked against the registered block types.
 * Every problem is reported at once, keyed by path (`content.3.attrs.url`).
 */
final class PrepareEntryContent
{
    public function __construct(
        private readonly BlockMigrator $migrator,
        private readonly BlockValidator $validator,
    ) {}

    /**
     * @param  array<mixed>  $blocks  submitted content
     * @param  array<mixed>  $stored  the entry's current content (keeps blocks of switched-off modules)
     * @return list<array<mixed>>
     *
     * @throws ValidationException
     */
    public function handle(array $blocks, array $stored = []): array
    {
        $result = $this->validator->validate($this->withIds($this->migrator->upgrade($blocks)), $stored);

        if (! $result->isValid()) {
            throw ValidationException::withMessages($result->errors);
        }

        return $result->blocks;
    }

    /**
     * @param  array<mixed>  $blocks
     * @return array<mixed>
     */
    private function withIds(array $blocks): array
    {
        foreach ($blocks as $index => $block) {
            if (! is_array($block) || array_is_list($block)) {
                continue;
            }
            if (($block['id'] ?? null) === null) {
                $block = ['id' => Str::random(12), ...$block];
            }
            if (is_array($block['children'] ?? null)) {
                $block['children'] = $this->withIds($block['children']);
            }
            $blocks[$index] = $block;
        }

        return $blocks;
    }
}
