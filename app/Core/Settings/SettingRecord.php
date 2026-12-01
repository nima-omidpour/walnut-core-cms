<?php

declare(strict_types=1);

namespace App\Core\Settings;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A row in the `settings` table. `value` is JSON text; secret values are encrypted first.
 *
 * @property int $id
 * @property string $group
 * @property string $key
 * @property string|null $value
 * @property bool $is_secret
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class SettingRecord extends Model
{
    protected $table = 'settings';

    /** @var list<string> */
    protected $fillable = ['group', 'key', 'value', 'is_secret'];

    /**
     * Never leak secret values when a record is serialised.
     *
     * @var list<string>
     */
    protected $hidden = ['value'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_secret' => 'boolean'];
    }
}
