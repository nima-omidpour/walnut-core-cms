<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A row in the `modules` table: whether a discovered module is enabled on this site.
 *
 * @property int $id
 * @property string $name
 * @property string $version
 * @property bool $enabled
 * @property Carbon|null $installed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class InstalledModule extends Model
{
    protected $table = 'modules';

    /** @var list<string> */
    protected $fillable = ['name', 'version', 'enabled', 'installed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'installed_at' => 'datetime',
        ];
    }
}
