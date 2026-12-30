<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\ContentFieldGroup;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A content type for the admin (task 3.2): what its list and editor screens show. The admin
 * builds a menu item, a list and an editor for every type from this, with no code per type.
 */
#[TypeScript]
final class ContentTypeData extends Data
{
    /**
     * @param  list<ContentFieldData>  $fields
     * @param  list<string>  $taxonomies  keys of the taxonomies its entries may use
     * @param  list<ContentOptionData>  $templates  theme templates the editor offers; empty: none to choose
     * @param  list<ContentFieldGroupData>  $groups  fields shown in the middle of the editor; the rest are in its side panel
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $singular_label,
        /** True for page and post, which have their own admin addresses (/pages, /posts). */
        public bool $built_in,
        /** First URL segment (`portfolio`); null for pages, which live at `/{slug}`. */
        public ?string $prefix,
        public bool $hierarchical,
        public bool $archive,
        public bool $dated,
        public bool $excerpt,
        public bool $featured_image,
        public string $icon,
        public array $fields,
        public array $taxonomies,
        public array $templates,
        public array $groups,
        /** Whether the dashboard has a button to add one. */
        public bool $quick_create,
    ) {}

    /**
     * @param  list<string>  $taxonomyKeys  every taxonomy key that exists
     */
    public static function fromType(ContentType $type, ContentTypeRegistry $types, array $taxonomyKeys): self
    {
        $templates = [];
        foreach ($type->templates as $value => $label) {
            $templates[] = new ContentOptionData($value, __($label));
        }

        return new self(
            name: $type->name,
            label: __($type->label),
            singular_label: __($type->singularLabel),
            built_in: $type->isBuiltIn(),
            prefix: $type->prefix,
            hierarchical: $type->hierarchical,
            archive: $type->archive,
            dated: $type->dated,
            excerpt: $type->excerpt,
            featured_image: $type->featuredImage,
            icon: $type->icon,
            fields: array_map(fn (ContentField $field): ContentFieldData => ContentFieldData::fromField($field), $type->fields),
            taxonomies: array_values(array_filter($taxonomyKeys, fn (string $key): bool => $types->allowsTaxonomy($type, $key))),
            templates: $templates,
            groups: array_map(fn (ContentFieldGroup $group): ContentFieldGroupData => new ContentFieldGroupData(__($group->label), $group->fields), $type->groups),
            quick_create: $type->quickCreate,
        );
    }
}
