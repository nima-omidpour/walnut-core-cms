<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use Illuminate\Support\HtmlString;

/**
 * What a block's Blade view gets as `$block`: its checked attributes and its rendered inner
 * blocks. Every accessor returns a value of the field's type, so views need no checks, and
 * rich text comes back as HTML built from escaped text, so views print everything with
 * `{{ }}` (never `{!! !!}`, docs/07).
 */
final readonly class BlockView
{
    /**
     * @param  array<string, mixed>  $attrs  attributes checked against the block's fields
     */
    public function __construct(
        public string $id,
        public string $type,
        private array $attrs,
        public HtmlString $children = new HtmlString(''),
    ) {}

    public function attr(string $name): mixed
    {
        return $this->attrs[$name] ?? null;
    }

    public function string(string $name): string
    {
        $value = $this->attrs[$name] ?? null;

        return is_string($value) || is_int($value) ? (string) $value : '';
    }

    public function integer(string $name): int
    {
        $value = $this->attrs[$name] ?? null;

        return is_int($value) ? $value : 0;
    }

    public function boolean(string $name): bool
    {
        return ($this->attrs[$name] ?? null) === true;
    }

    /** The image of a media field, or null when none is chosen or it no longer exists. */
    public function image(string $name): ?MediaImage
    {
        return $this->find($this->attrs[$name] ?? null);
    }

    /**
     * The image of a media field inside a list item.
     *
     * @param  array<string, mixed>  $item  one of {@see items()}
     */
    public function itemImage(array $item, string $name): ?MediaImage
    {
        return $this->find($item[$name] ?? null);
    }

    /** A rich text field as HTML. */
    public function richText(string $name): HtmlString
    {
        $value = $this->attrs[$name] ?? null;

        return RichText::toHtml(is_array($value) ? $value : []);
    }

    /** A rich text field without formatting, such as for an `alt` or `aria-label`. */
    public function plainText(string $name): string
    {
        $value = $this->attrs[$name] ?? null;

        return RichText::plainText(is_array($value) ? $value : []);
    }

    /**
     * The items of a list field.
     *
     * @return list<array<string, mixed>>
     */
    public function items(string $name): array
    {
        $value = $this->attrs[$name] ?? null;

        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    private function find(mixed $id): ?MediaImage
    {
        return is_int($id) ? (app(MediaResolver::class)->images([$id])[$id] ?? null) : null;
    }
}
