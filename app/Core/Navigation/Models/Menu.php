<?php

declare(strict_types=1);

namespace App\Core\Navigation\Models;

use App\Core\I18n\Locale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A menu: a named, nested list of links. It may fill one of the active theme's menu locations.
 *
 * @property int $id
 * @property string $name
 * @property Locale $locale the language of the pages that show it (ADR 0020)
 * @property string|null $location key from the theme's menu_locations
 * @property int|null $items_count with withCount('items')
 */
final class Menu extends Model
{
    protected $fillable = ['name', 'location', 'locale'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['locale' => Locale::class];
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('position')->orderBy('id');
    }
}
