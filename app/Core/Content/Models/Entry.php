<?php

declare(strict_types=1);

namespace App\Core\Content\Models;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\Locale;
use App\Core\Seo\Actions\SaveSeoMeta;
use App\Core\Seo\HasSeoMeta;
use App\Core\Seo\Models\SeoMeta;
use App\Core\Translation\Models\TranslationState;
use App\Models\User;
use Database\Factories\EntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Searchable;

/**
 * A page, post or custom-type item (docs/03). Trashing is a soft delete.
 *
 * @property int $id
 * @property string $type
 * @property string|null $search_text normalised text for the site search (IndexEntry) the content type's name: page, post or a registered custom type (task 3.2)
 * @property Locale $locale
 * @property string|null $translation_key shared by the translations of one entry, one per language (ADR 0020)
 * @property string $title
 * @property string $slug normalised, unique per type and locale (task 1.2)
 * @property EntryStatus $status
 * @property list<array<string, mixed>>|null $content editor blocks (task 1.5)
 * @property array<string, mixed>|null $fields custom-type fields
 * @property string|null $excerpt
 * @property int|null $author_id
 * @property int|null $parent_id
 * @property string|null $template theme view used to render it, when not the default
 * @property Carbon|null $published_at UTC
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'type', 'locale', 'title', 'slug', 'status', 'content', 'fields', 'excerpt',
    'author_id', 'parent_id', 'template', 'published_at',
])]
#[UseFactory(EntryFactory::class)]
final class Entry extends Model implements HasSeoMeta
{
    /** @use HasFactory<EntryFactory> */
    use HasFactory, Searchable, SoftDeletes;

    /**
     * What Scout searches (task 3.5): the normalised text IndexEntry writes. The database driver
     * reads the keys as column names and uses the FULLTEXT index in boolean mode.
     *
     * @return array<string, string>
     */
    #[SearchUsingFullText(['search_text'], ['mode' => 'boolean'])]
    public function toSearchableArray(): array
    {
        return ['search_text' => (string) $this->search_text];
    }

    protected static function booted(): void
    {
        // Morph rows have no foreign key: remove the SEO row when the entry is really deleted.
        // A trashed entry keeps it, so restoring brings it back.
        self::forceDeleted(fn (self $entry) => app(SaveSeoMeta::class)->forget($entry));
    }

    /**
     * Search engine settings (seo_meta, task 1.16); none until an editor sets one.
     *
     * @return MorphOne<SeoMeta, $this>
     */
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'locale' => 'fa',
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'status' => EntryStatus::class,
            // Integers whatever the database driver returns: EntryPolicy compares author_id strictly.
            'author_id' => 'integer',
            'parent_id' => 'integer',
            'content' => 'array',
            'fields' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<Entry, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * The entry in every language it was translated to, itself included; empty when it never was.
     *
     * @return HasMany<Entry, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(self::class, 'translation_key', 'translation_key');
    }

    /**
     * For a translation: how it stands against the main language (ADR 0021).
     *
     * @return HasOne<TranslationState, $this>
     */
    public function translationState(): HasOne
    {
        return $this->hasOne(TranslationState::class);
    }

    /**
     * @return HasMany<Entry, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsToMany<Term, $this>
     */
    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class, 'entry_term');
    }

    /**
     * @param  Builder<Entry>  $query
     */
    public function scopeOfType(Builder $query, ContentType|string $type): void
    {
        $query->where('type', $type instanceof ContentType ? $type->name : $type);
    }

    /**
     * Entries whose content type is registered: those of a switched-off module are left out.
     *
     * @param  Builder<Entry>  $query
     */
    public function scopeOfRegisteredType(Builder $query): void
    {
        $query->whereIn('type', app(ContentTypeRegistry::class)->names());
    }

    /** The entry's content type (a stand-in when its module was switched off). */
    public function contentType(): ContentType
    {
        return app(ContentTypeRegistry::class)->resolve($this->type);
    }

    /**
     * Visible on the public site: published, with a publish time that has passed.
     *
     * @param  Builder<Entry>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', EntryStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Visible on the public site: published, its time has passed, and its content type is still
     * registered (an entry of a switched-off module's type is hidden, task 3.2).
     */
    public function isPublished(): bool
    {
        return $this->status === EntryStatus::Published
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now())
            && app(ContentTypeRegistry::class)->has($this->type);
    }
}
