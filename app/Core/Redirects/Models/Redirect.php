<?php

declare(strict_types=1);

namespace App\Core\Redirects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A redirect from a path of this site that would otherwise be a 404 (task 1.17). Checked only
 * when nothing else answers the address, so it never hides a live page.
 *
 * @property int $id
 * @property string $from_path decoded, leading slash, no query or trailing slash
 * @property string $to_path a path of this site (decoded, may have a query) or an http(s) address
 * @property int $status_code 301 or 302
 * @property int $hits
 * @property Carbon|null $last_hit_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class Redirect extends Model
{
    public const STATUS_CODES = [301, 302];

    protected $fillable = ['from_path', 'to_path', 'status_code'];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }
}
