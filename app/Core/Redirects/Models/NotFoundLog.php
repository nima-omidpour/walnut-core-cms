<?php

declare(strict_types=1);

namespace App\Core\Redirects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One public path that answered 404, with how often and when it was last asked for (task
 * 1.17). Feeds "create redirect" in the admin; kept to the newest rows by PruneNotFoundLog.
 *
 * @property int $id
 * @property string $path decoded, leading slash, no query
 * @property int $hits
 * @property Carbon $last_seen_at
 */
final class NotFoundLog extends Model
{
    public $timestamps = false;

    protected $table = 'not_found_log';

    protected $fillable = ['path', 'hits', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }
}
