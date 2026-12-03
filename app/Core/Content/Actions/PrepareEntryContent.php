<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockValidator;
use App\Core\Content\Blocks\PreparedContent;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns submitted blocks into what is stored (ADR 0007): older block versions are upgraded,
 * blocks without an id get one, and the result is checked against the registered block types.
 * Every problem is reported at once, keyed by path (`content.3.attrs.url`).
 *
 * Restricted blocks (a type with a permission, such as HTML with `content.html`) may be added or
 * changed only by a user holding that permission. A restricted block sent back unchanged, moved
 * or removed needs none. The changes are returned for the activity log.
 */
final class PrepareEntryContent
{
    public function __construct(
        private readonly BlockMigrator $migrator,
        private readonly BlockValidator $validator,
        private readonly BlockRegistry $registry,
    ) {}

    /**
     * @param  array<mixed>  $blocks  submitted content
     * @param  array<mixed>  $stored  the entry's current content (keeps blocks of switched-off modules)
     * @param  User|null  $actor  who saves; null for trusted system code (imports, seeders)
     *
     * @throws RestrictedBlocksDenied when the actor may not add or change a restricted block
     * @throws ValidationException
     */
    public function handle(array $blocks, array $stored = [], ?User $actor = null): PreparedContent
    {
        $result = $this->validator->validate($this->withIds($this->migrator->upgrade($blocks)), $stored);

        if (! $result->isValid()) {
            throw ValidationException::withMessages($result->errors);
        }

        $before = $this->restricted($this->migrator->upgrade($stored), 'content');
        $after = $this->restricted($result->blocks, 'content');

        $changes = [];
        $denied = [];
        foreach ($after as $id => $block) {
            $previous = $before[$id] ?? null;
            $unchanged = $previous !== null && $previous['type'] === $block['type'] && $previous['attrs'] == $block['attrs'];
            if ($unchanged) {
                continue;
            }
            if ($actor !== null && ! $actor->checkPermissionTo($block['permission'])) {
                $denied[] = ['id' => $id, 'type' => $block['type'], 'path' => $block['path']];

                continue;
            }
            $changes[] = ['id' => $id, 'type' => $block['type'], 'before' => $previous['attrs'] ?? null, 'after' => $block['attrs']];
        }

        if ($denied !== []) {
            throw RestrictedBlocksDenied::for($denied);
        }

        foreach (array_diff_key($before, $after) as $id => $block) {
            $changes[] = ['id' => (string) $id, 'type' => $block['type'], 'before' => $block['attrs'], 'after' => null];
        }

        return new PreparedContent($result->blocks, $changes);
    }

    /**
     * Restricted blocks anywhere in the document, by id.
     *
     * @param  array<mixed>  $blocks
     * @return array<string, array{type: string, permission: string, attrs: array<mixed>, path: string}>
     */
    private function restricted(array $blocks, string $path): array
    {
        $found = [];
        foreach ($blocks as $index => $block) {
            if (! is_array($block) || ! is_string($block['id'] ?? null) || ! is_string($block['type'] ?? null)) {
                continue;
            }
            $at = $path.'.'.$index;
            $permission = $this->registry->find($block['type'])?->permission();
            if ($permission !== null) {
                $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
                $found[$block['id']] = ['type' => $block['type'], 'permission' => $permission, 'attrs' => $attrs, 'path' => $at];
            }
            if (is_array($block['children'] ?? null)) {
                $found += $this->restricted($block['children'], $at.'.children');
            }
        }

        return $found;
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
