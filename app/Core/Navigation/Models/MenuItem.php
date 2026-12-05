<?php

declare(strict_types=1);

namespace App\Core\Navigation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One link of a menu: to an entry (`linkable`) or to a URL. `position` orders siblings.
 *
 * @property int $id
 * @property int $menu_id
 * @property int|null $parent_id
 * @property int $position
 * @property string $label
 * @property string|null $linkable_type
 * @property int|null $linkable_id
 * @property string|null $url
 * @property bool $new_tab
 */
final class MenuItem extends Model
{
    protected $fillable = [
        'menu_id', 'parent_id', 'position', 'label', 'linkable_type', 'linkable_id', 'url', 'new_tab',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'menu_id' => 'integer',
            'parent_id' => 'integer',
            'position' => 'integer',
            'linkable_id' => 'integer',
            'new_tab' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function linkable(): MorphTo
    {
        // Trashed entries still load, so the builder can say the link is broken.
        return $this->morphTo()->withTrashed();
    }
}
