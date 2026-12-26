<?php

declare(strict_types=1);

namespace App\Core\Content\Models;

use App\Core\Seo\HasSeoMeta;
use App\Core\Seo\Models\SeoMeta;
use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * One category, tag or custom term. Nesting (parent_id) is only meaningful in hierarchical
 * taxonomies; the parent must belong to the same taxonomy (enforced by the actions, task 1.10).
 *
 * @property int $id
 * @property int $taxonomy_id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug unique within its taxonomy
 * @property string|null $description
 * @property int $position order among its siblings (0 first)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['taxonomy_id', 'parent_id', 'name', 'slug', 'description', 'position'])]
#[UseFactory(TermFactory::class)]
final class Term extends Model implements HasSeoMeta
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['position' => 'integer', 'parent_id' => 'integer'];
    }

    /**
     * Search engine settings (seo_meta); none until an editor sets one.
     *
     * @return MorphOne<SeoMeta, $this>
     */
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * @return BelongsTo<Taxonomy, $this>
     */
    public function taxonomy(): BelongsTo
    {
        return $this->belongsTo(Taxonomy::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Its name, slug and description in the additional languages (ADR 0020).
     *
     * @return HasMany<TermTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(TermTranslation::class);
    }

    /**
     * @return BelongsToMany<Entry, $this>
     */
    public function entries(): BelongsToMany
    {
        return $this->belongsToMany(Entry::class, 'entry_term');
    }
}
