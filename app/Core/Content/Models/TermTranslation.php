<?php

declare(strict_types=1);

namespace App\Core\Content\Models;

use App\Core\I18n\Locale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A term's texts in an additional language (ADR 0020).
 *
 * @property int $id
 * @property int $term_id
 * @property int $taxonomy_id the term's taxonomy, for the unique slug
 * @property Locale $locale
 * @property string $name
 * @property string $slug unique within its taxonomy and language
 * @property string|null $description
 * @property-read Term $term
 */
final class TermTranslation extends Model
{
    protected $fillable = ['term_id', 'taxonomy_id', 'locale', 'name', 'slug', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['locale' => Locale::class, 'term_id' => 'integer', 'taxonomy_id' => 'integer'];
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
