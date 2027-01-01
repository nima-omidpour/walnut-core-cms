<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

use App\Core\Content\Support\EntryUrl;
use InvalidArgumentException;

/**
 * The content types the site knows (task 3.2, ADR 0012): page and post from the core, and those
 * the enabled modules register in their service providers. A type that is no longer registered
 * keeps its entries, but they are hidden from the public site, the sitemap and the admin lists.
 *
 * A singleton: register types while the application boots, never during a request.
 */
final class ContentTypeRegistry
{
    /** @var array<string, ContentType> */
    private array $types = [];

    public function __construct()
    {
        $this->register(ContentType::page());
        $this->register(ContentType::post());
    }

    /**
     * @throws InvalidArgumentException when the name or URL prefix is taken, or the prefix is a word the site uses itself
     */
    public function register(ContentType $type): void
    {
        if (isset($this->types[$type->name])) {
            throw new InvalidArgumentException("The content type \"{$type->name}\" is already registered.");
        }

        if (! $type->isBuiltIn()) {
            if ($type->prefix === null) {
                throw new InvalidArgumentException("The content type \"{$type->name}\" needs a URL prefix.");
            }
            if (EntryUrl::isReservedPageSlug($type->prefix)) {
                throw new InvalidArgumentException("The URL prefix \"{$type->prefix}\" of the content type \"{$type->name}\" is used by the site itself.");
            }
            foreach ($this->types as $other) {
                if ($other->prefix === $type->prefix) {
                    throw new InvalidArgumentException("The URL prefix \"{$type->prefix}\" is already used by the content type \"{$other->name}\".");
                }
            }
        }

        $this->types[$type->name] = $type;
    }

    public function has(string $name): bool
    {
        return isset($this->types[$name]);
    }

    public function get(string $name): ?ContentType
    {
        return $this->types[$name] ?? null;
    }

    /** The registered type, or a stand-in for one whose module was switched off. */
    public function resolve(string $name): ContentType
    {
        return $this->types[$name] ?? ContentType::unregistered($name);
    }

    /**
     * @return list<ContentType>
     */
    public function all(): array
    {
        return array_values($this->types);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->types);
    }

    /**
     * Names of the types the public search looks in.
     *
     * @return list<string>
     */
    public function searchableNames(): array
    {
        return array_values(array_map(
            fn (ContentType $type): string => $type->name,
            array_filter($this->types, fn (ContentType $type): bool => $type->searchable),
        ));
    }

    /** The custom type whose entries live under `/{prefix}/`. */
    public function forPrefix(string $prefix): ?ContentType
    {
        foreach ($this->types as $type) {
            if (! $type->isBuiltIn() && $type->prefix === $prefix) {
                return $type;
            }
        }

        return null;
    }

    /**
     * URL prefixes of the custom types: a page may not take one as its slug.
     *
     * @return list<string>
     */
    public function customPrefixes(): array
    {
        $prefixes = [];
        foreach ($this->types as $type) {
            if (! $type->isBuiltIn() && $type->prefix !== null) {
                $prefixes[] = $type->prefix;
            }
        }

        return $prefixes;
    }

    /**
     * Taxonomy keys that belong to a custom type: types that share taxonomies (page and post)
     * do not offer them.
     *
     * @return list<string>
     */
    public function ownedTaxonomies(): array
    {
        $keys = [];
        foreach ($this->types as $type) {
            foreach ($type->taxonomies ?? [] as $key) {
                $keys[$key] = true;
            }
        }

        return array_keys($keys);
    }

    /**
     * The other sites that the maps of the types' fields show pictures from (ADR 0024).
     *
     * @return list<string>
     */
    public function mapOrigins(): array
    {
        $origins = [];
        foreach ($this->types as $type) {
            foreach ($type->fields as $field) {
                $origin = $field->mapView()?->origin();
                if ($origin !== null) {
                    $origins[$origin] = true;
                }
            }
        }

        return array_keys($origins);
    }

    /** Whether entries of this type may use terms of this taxonomy. */
    public function allowsTaxonomy(ContentType $type, string $taxonomyKey): bool
    {
        return $type->taxonomies === null
            ? ! in_array($taxonomyKey, $this->ownedTaxonomies(), true)
            : in_array($taxonomyKey, $type->taxonomies, true);
    }
}
