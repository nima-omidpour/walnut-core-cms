<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

/**
 * The translation as it should become. The texts still to be translated hold the source text in
 * `document` until fill() puts the translations in.
 *
 * @phpstan-import-type Document from EntryDocument
 */
final readonly class MergePlan
{
    /**
     * @param  Document  $document
     * @param  list<TextItem>  $texts
     * @param  bool  $changed  whether the translation lacks something of the source
     */
    public function __construct(public array $document, public array $texts, public bool $changed) {}

    /**
     * @param  array<string, string|list<array<string, mixed>>>  $translations  by TextItem::key()
     * @return Document|null null when a translation is missing
     */
    public function fill(array $translations): ?array
    {
        $document = $this->document;
        foreach ($this->texts as $text) {
            $translation = $translations[$text->key()] ?? null;
            if ($translation === null) {
                return null;
            }
            $place = &$document;
            foreach ($text->path as $step) {
                $place = &$place[$step];
            }
            $place = $translation;
            unset($place);
        }

        /** @var Document $document */
        return $document;
    }
}
