<?php

declare(strict_types=1);

namespace Tests\Support\Blocks;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\Field;

/**
 * A test block that has changed format twice, to test migrations:
 *
 * - v1: { type: "info"|"alert", text: "plain text" }
 * - v2: `type` renamed to `tone`, with "info" → "note" and "alert" → "warning"
 * - v3: `text` becomes rich text, and a `title` is added
 */
final class CalloutBlock extends BlockType
{
    public function name(): string
    {
        return 'test/callout';
    }

    public function label(): string
    {
        return 'Callout';
    }

    public function version(): int
    {
        return 3;
    }

    protected function defineFields(): array
    {
        return [
            Field::enum('tone', ['note', 'warning']),
            Field::string('title'),
            Field::richText('text'),
        ];
    }

    public function migrations(): array
    {
        return [
            1 => function (array $block): array {
                $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
                $attrs['tone'] = ($attrs['type'] ?? 'info') === 'alert' ? 'warning' : 'note';
                unset($attrs['type']);
                $block['attrs'] = $attrs;

                return $block;
            },
            2 => function (array $block): array {
                $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
                $text = is_string($attrs['text'] ?? null) ? $attrs['text'] : '';
                $attrs['text'] = $text === '' ? [] : [['type' => 'text', 'text' => $text]];
                $attrs['title'] = '';
                $block['attrs'] = $attrs;

                return $block;
            },
        ];
    }
}
