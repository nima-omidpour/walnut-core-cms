<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\Content\Models\Entry;

/**
 * The parts of an entry a translation follows, in one array: its texts and values. Not the slug,
 * parent, template, dates and status, which each language has of its own.
 *
 * @phpstan-type Document array{title: string, excerpt: string|null, content: list<mixed>, fields: array<string, mixed>, terms: list<int>, seo: array{title: string|null, description: string|null, og_image_id: int|null}}
 */
final class EntryDocument
{
    /**
     * @return Document
     */
    public static function of(Entry $entry): array
    {
        $seo = $entry->seo()->first();

        return self::shape(
            title: $entry->title,
            excerpt: $entry->excerpt,
            content: $entry->content ?? [],
            fields: $entry->fields ?? [],
            terms: $entry->terms()->pluck('terms.id')->all(),
            seoTitle: $seo?->title,
            seoDescription: $seo?->description,
            seoImage: $seo?->og_image_id,
        );
    }

    /**
     * @param  array<mixed>  $content
     * @param  array<mixed>  $fields
     * @param  array<mixed>  $terms
     * @return Document
     */
    public static function shape(
        string $title,
        ?string $excerpt,
        array $content,
        array $fields,
        array $terms,
        ?string $seoTitle,
        ?string $seoDescription,
        int|string|null $seoImage,
    ): array {
        $terms = array_map(intval(...), array_values($terms));
        sort($terms);

        $named = [];
        foreach ($fields as $name => $value) {
            if ($value !== null) {
                $named[(string) $name] = $value;
            }
        }

        return [
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => array_values($content),
            'fields' => $named,
            'terms' => $terms,
            'seo' => [
                'title' => $seoTitle,
                'description' => $seoDescription,
                'og_image_id' => $seoImage === null ? null : (int) $seoImage,
            ],
        ];
    }
}
