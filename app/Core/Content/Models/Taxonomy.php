<?php

declare(strict_types=1);

namespace App\Core\Content\Models;

use Database\Factories\TaxonomyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A way of grouping entries: categories, tags, or one a module adds. Each has a stable `key`;
 * the admin shows a translated label for the built-in ones and `name` for the rest.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property bool $hierarchical terms can nest (categories) or not (tags)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'name', 'hierarchical'])]
#[UseFactory(TaxonomyFactory::class)]
final class Taxonomy extends Model
{
    /** @use HasFactory<TaxonomyFactory> */
    use HasFactory;

    public const CATEGORY = 'category';

    public const TAG = 'tag';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['hierarchical' => 'boolean'];
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class);
    }
}
