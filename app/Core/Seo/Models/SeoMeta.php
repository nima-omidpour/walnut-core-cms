<?php

declare(strict_types=1);

namespace App\Core\Seo\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Search engine settings of one entry or term (docs/03). Empty fields mean "use the default"
 * (the name or title, and the description or excerpt).
 *
 * @property int $id
 * @property string $seoable_type
 * @property int $seoable_id
 * @property string|null $title
 * @property string|null $description
 * @property string|null $canonical
 * @property string|null $robots
 * @property int|null $og_image_id
 * @property array<string, mixed>|null $schema
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description', 'canonical', 'robots', 'og_image_id', 'schema'])]
final class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    /** The robots values an editor may choose; null means index, follow. */
    public const ROBOTS = ['noindex,follow', 'index,nofollow', 'noindex,nofollow'];

    /** The fields the admin edits, in the order of the form. */
    public const EDITABLE = ['title', 'description', 'canonical', 'robots'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['schema' => 'array', 'og_image_id' => 'integer'];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /** True when every edited field is empty, so the row can be removed. */
    public function isEmpty(): bool
    {
        foreach ([...self::EDITABLE, 'og_image_id', 'schema'] as $field) {
            if ($this->getAttribute($field) !== null && $this->getAttribute($field) !== '') {
                return false;
            }
        }

        return true;
    }
}
