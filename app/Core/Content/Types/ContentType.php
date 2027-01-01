<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * A kind of entry (task 3.2, ADR 0012): page, post, or a type a module declares in code, such as
 * a portfolio project. Every type lives in the one `entries` table, so it gets slugs, the block
 * editor, SEO fields, revisions, the trash, menus and search without code of its own.
 *
 * A custom type is public at `/{prefix}/{slug}`, with a list of its published entries at
 * `/{prefix}` when `archive` is on. Pages (no prefix) live at `/{slug}`; posts use the blog
 * routes. Register a type in a service provider:
 *
 *     app(ContentTypeRegistry::class)->register(new ContentType(
 *         name: 'project', label: 'Projects', singularLabel: 'Project', prefix: 'portfolio',
 *         fields: [ContentField::text('client', 'Client')], taxonomies: ['project_type'],
 *     ));
 *
 * Labels are source strings, translated with `__()` where they are shown.
 */
final readonly class ContentType
{
    public const PAGE = 'page';

    public const POST = 'post';

    private const NAME_PATTERN = '/^[a-z][a-z0-9_]{0,49}$/';

    /** A URL segment: lower-case Latin letters, digits and single dashes. */
    private const PREFIX_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    private const TEMPLATE_PATTERN = '/^[a-z0-9][a-z0-9_-]*(\.[a-z0-9][a-z0-9_-]*)*$/';

    /**
     * @param  list<ContentField>  $fields
     * @param  list<string>|null  $taxonomies  taxonomy keys its entries may use; null: every taxonomy no custom type declares (category, tag and those made in the admin)
     * @param  array<string, string>  $templates  theme templates the editor offers (`templates/<name>.blade.php`) => label
     * @param  list<ContentFieldGroup>  $groups  fields shown in the middle of the editor; the rest stay in its side panel
     */
    public function __construct(
        public string $name,
        /** Plural, for menus and lists ("Projects"). */
        public string $label,
        /** One entry ("Project"). */
        public string $singularLabel,
        /** First URL segment; null only for pages, which live at `/{slug}`. */
        public ?string $prefix = null,
        /** Entries can sit under another entry of the type (parent_id). Their URLs stay flat. */
        public bool $hierarchical = false,
        /** A public list of the published entries at `/{prefix}`. */
        public bool $archive = true,
        /** Entries show their publish date and author, and are articles to search engines. */
        public bool $dated = false,
        public array $fields = [],
        public ?array $taxonomies = [],
        public array $templates = [],
        public bool $excerpt = true,
        public bool $featuredImage = true,
        /** Found by the public search. */
        public bool $searchable = true,
        /** A lucide icon name for the admin menu (`Briefcase`, `FileText`...). */
        public string $icon = 'FileText',
        public array $groups = [],
        /** A "New ..." button on the dashboard, for the type editors add to most. */
        public bool $quickCreate = false,
    ) {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException("Invalid content type name \"{$name}\": use lower-case letters, digits and _, starting with a letter.");
        }
        if ($prefix !== null && (preg_match(self::PREFIX_PATTERN, $prefix) !== 1 || strlen($prefix) > 50)) {
            throw new InvalidArgumentException("Invalid URL prefix \"{$prefix}\" for the content type \"{$name}\".");
        }

        $names = [];
        foreach ($fields as $field) {
            if (isset($names[$field->name])) {
                throw new InvalidArgumentException("The content type \"{$name}\" declares the field \"{$field->name}\" twice.");
            }
            $names[$field->name] = true;
        }
        foreach ($fields as $field) {
            foreach ([$field, ...$field->fields] as $candidate) {
                if ($candidate->of !== null && $this->field($candidate->of)?->type !== ContentFieldType::List) {
                    throw new InvalidArgumentException("The field \"{$candidate->name}\" of the content type \"{$name}\" chooses from \"{$candidate->of}\", which is not a list of that type.");
                }
            }
        }
        foreach ($fields as $field) {
            foreach ($field->fills as $filled) {
                if ($filled === $field->name || ! in_array($this->field($filled)?->type, [ContentFieldType::Text, ContentFieldType::Textarea], true)) {
                    throw new InvalidArgumentException("The map of the field \"{$field->name}\" of the content type \"{$name}\" fills in \"{$filled}\", which is not another text field of that type.");
                }
            }
        }
        $grouped = [];
        foreach ($groups as $group) {
            foreach ($group->fields as $field) {
                if (! isset($names[$field]) || isset($grouped[$field])) {
                    throw new InvalidArgumentException("The group \"{$group->label}\" of the content type \"{$name}\" has the field \"{$field}\", which the type does not declare or which is in a group already.");
                }
                $grouped[$field] = true;
            }
        }
        foreach (array_keys($templates) as $template) {
            if (preg_match(self::TEMPLATE_PATTERN, $template) !== 1) {
                throw new InvalidArgumentException("Invalid template name \"{$template}\" for the content type \"{$name}\".");
            }
        }
    }

    /** Pages: a tree at `/{slug}`, no date, the front page can be one of them. */
    public static function page(): self
    {
        return new self(
            name: self::PAGE,
            label: 'Pages',
            singularLabel: 'Page',
            prefix: null,
            hierarchical: true,
            archive: false,
            taxonomies: null,
            icon: 'FileText',
        );
    }

    /** Posts: dated, at `/blog/{slug}`, listed on the blog and in the category, tag, author and date archives. */
    public static function post(): self
    {
        return new self(
            name: self::POST,
            label: 'Posts',
            singularLabel: 'Post',
            prefix: 'blog',
            archive: true,
            dated: true,
            taxonomies: null,
            icon: 'Newspaper',
        );
    }

    /** One of the core types (page, post), whose routes and views the core has written out. */
    public function isBuiltIn(): bool
    {
        return in_array($this->name, [self::PAGE, self::POST], true);
    }

    public function is(string $name): bool
    {
        return $this->name === $name;
    }

    /**
     * Refuses a template the type does not offer. A type that lists none (page, post) accepts any
     * theme template name, as before task 3.2.
     *
     * @throws ValidationException on `template`
     */
    public function assertTemplate(?string $template): void
    {
        if ($template !== null && $template !== '' && $this->templates !== [] && ! array_key_exists($template, $this->templates)) {
            throw ValidationException::withMessages(['template' => [__('Choose one of the templates offered for this kind of content.')]]);
        }
    }

    public function field(string $name): ?ContentField
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    /** The public path of an entry of this type with this slug, URL-encoded (pages: `/{slug}`). */
    public function path(string $slug): string
    {
        return $this->decodedPath(rawurlencode($slug));
    }

    /** The same path with the slug as it is (`/portfolio/پروژه`), as redirects store paths. */
    public function decodedPath(string $slug): string
    {
        return $this->prefix === null ? '/'.$slug : '/'.$this->prefix.'/'.$slug;
    }

    /** The public list of this type, or null when it has none. */
    public function archivePath(): ?string
    {
        return $this->archive && $this->prefix !== null ? '/'.$this->prefix : null;
    }

    /**
     * Stands in for a type that is no longer registered (its module was switched off). Its
     * entries stay in the database, are hidden from the site and can still be opened in the
     * admin.
     */
    public static function unregistered(string $name): self
    {
        return new self(
            name: preg_match(self::NAME_PATTERN, $name) === 1 ? $name : 'unknown',
            label: $name,
            singularLabel: $name,
            prefix: null,
            archive: false,
            searchable: false,
        );
    }
}
