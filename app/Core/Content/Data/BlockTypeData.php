<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\Field;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A registered block type, as the editor needs it (GET /blocks): the current format version,
 * the fields with their limits, which blocks it may contain (null: none) and which containers
 * it may be placed in (`parents`, null: anywhere), and the permission needed to add or change one
 * (`permission`, null: none). The editor
 * creates blocks at this version and checks them with these fields before saving; the server
 * checks them again.
 */
#[TypeScript]
final class BlockTypeData extends Data
{
    /**
     * @param  list<BlockFieldData>  $fields
     * @param  list<string>|null  $parents
     */
    public function __construct(
        public string $name,
        public int $version,
        public string $label,
        public string $category,
        public array $fields,
        public ?BlockChildrenData $children,
        public ?array $parents,
        public ?string $permission,
    ) {}

    public static function fromType(BlockType $type): self
    {
        $children = $type->children();

        return new self(
            name: $type->name(),
            version: $type->version(),
            label: $type->label(),
            category: $type->category(),
            fields: array_map(fn (Field $field): BlockFieldData => BlockFieldData::fromField($field), $type->fields()),
            children: $children === null ? null : BlockChildrenData::fromRule($children),
            parents: $type->parents(),
            permission: $type->permission(),
        );
    }
}
