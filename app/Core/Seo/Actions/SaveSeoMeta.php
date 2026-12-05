<?php

declare(strict_types=1);

namespace App\Core\Seo\Actions;

use App\Core\Seo\HasSeoMeta;
use App\Core\Seo\Models\SeoMeta;
use Illuminate\Database\Eloquent\Model;

/**
 * Saves the search engine fields of an entry or term (docs/03 `seo_meta`). Only the given fields
 * change; empty strings are stored as null ("use the default"). A row left with nothing in it
 * is removed, so seo_meta only holds real overrides.
 */
final class SaveSeoMeta
{
    /** Whether the last handle() call changed, created or removed the row. */
    private bool $changed = false;

    /**
     * @param  array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}  $fields  validated
     */
    public function handle(Model&HasSeoMeta $owner, array $fields): ?SeoMeta
    {
        $this->changed = false;
        $relation = $owner->seo();
        /** @var SeoMeta $seo */
        $seo = $relation->first() ?? $relation->make();

        foreach (SeoMeta::EDITABLE as $field) {
            if (array_key_exists($field, $fields)) {
                $value = $fields[$field];
                $seo->setAttribute($field, is_string($value) && trim($value) !== '' ? trim($value) : null);
            }
        }
        if (array_key_exists('og_image_id', $fields)) {
            $image = $fields['og_image_id'];
            $seo->og_image_id = is_int($image) && $image > 0 ? $image : null;
        }

        if ($seo->isEmpty()) {
            if ($seo->exists) {
                $seo->delete();
                $this->changed = true;
            }
            $owner->setRelation('seo', null);

            return null;
        }

        $this->changed = ! $seo->exists || $seo->isDirty();
        $seo->save();
        $owner->setRelation('seo', $seo);

        return $seo;
    }

    public function changed(): bool
    {
        return $this->changed;
    }

    /** Removes the SEO row of a model that is being deleted (morphs have no foreign key). */
    public function forget(Model $owner): void
    {
        SeoMeta::query()
            ->where('seoable_type', $owner->getMorphClass())
            ->where('seoable_id', $owner->getKey())
            ->delete();
    }
}
