<?php

declare(strict_types=1);

namespace App\Core\Forms\Models;

use App\Core\Forms\Settings\FormsSettings;
use App\Core\Forms\Support\Attachments;
use App\Core\Settings\SettingsManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a visitor sent. Personal data: deleted with its attachments after the retention period
 * (docs/07), by the daily `model:prune`.
 *
 * @property int $id
 * @property int $form_id
 * @property array<int, array{name: string, label: string, type: string, value: string}> $data
 * @property array<int, array{label: string, name: string, path: string, mime: string, size: int}>|null $files
 * @property int $files_size bytes of all attachments together
 * @property string|null $source
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property-read Form $form
 */
final class FormSubmission extends Model
{
    use Prunable;

    protected $fillable = ['form_id', 'data', 'files', 'files_size', 'source', 'ip', 'user_agent'];

    protected $hidden = ['ip', 'user_agent'];

    protected function casts(): array
    {
        return [
            // Persian written as it is, so the messages can be searched.
            'data' => 'json:unicode',
            'files' => 'json:unicode',
            'files_size' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        $days = app(SettingsManager::class)->get(FormsSettings::name(), 'retention_days');

        return self::query()->where('created_at', '<', now()->subDays(max(1, is_int($days) ? $days : FormsSettings::DEFAULT_RETENTION_DAYS)));
    }

    protected function pruning(): void
    {
        app(Attachments::class)->delete($this);
    }
}
