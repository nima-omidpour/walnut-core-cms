<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use App\Models\User;

/**
 * Brings a translation up to date with the main language by comparing three versions: the source
 * now, the source the translation was last matched with (`$previous`), and the translation now
 * (ADR 0021). What did not change in the source stays as the translator left it.
 *
 * @phpstan-import-type Document from EntryDocument
 */
final class TranslationMerger
{
    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly BlockMigrator $migrator,
    ) {}

    /**
     * Everything: changed texts are listed for translating; changed values (numbers, pictures,
     * choices), new and removed blocks follow the source.
     *
     * @param  Document  $source
     * @param  Document  $previous
     * @param  Document  $target
     * @param  bool  $first  the first automatic translation: also takes texts still in the main language
     * @param  User|null  $actor  who saves the result: restricted blocks (HTML) they may not change are left alone; null counts every change
     */
    public function plan(ContentType $type, array $source, array $previous, array $target, Locale $locale, bool $first = false, ?User $actor = null): MergePlan
    {
        return $this->run($type, $source, $previous, $target, new MergeRun($this->blocks, $locale, true, $first, $actor));
    }

    /**
     * Only the values whose place is certain; every text and block of the translation stays.
     *
     * @param  Document  $source
     * @param  Document  $previous
     * @param  Document  $target
     * @return Document
     */
    public function values(ContentType $type, array $source, array $previous, array $target, Locale $locale): array
    {
        return $this->run($type, $source, $previous, $target, new MergeRun($this->blocks, $locale, false, false, null))->document;
    }

    /**
     * The document with its blocks at their current versions, so versions are compared alike.
     *
     * @param  Document  $document
     * @return Document
     */
    public function upgraded(array $document): array
    {
        $document['content'] = array_values($this->migrator->upgrade($document['content']));

        return $document;
    }

    /**
     * @param  Document  $source
     * @param  Document  $previous
     * @param  Document  $target
     */
    private function run(ContentType $type, array $source, array $previous, array $target, MergeRun $run): MergePlan
    {
        return $run->merge($type, $this->upgraded($source), $this->upgraded($previous), $this->upgraded($target));
    }
}
