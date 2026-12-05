<?php

declare(strict_types=1);

namespace App\Core\Seo\Support;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Support\JsonLd;
use App\Core\Settings\Groups\SeoSettings;

/**
 * schema.org builders for the JSON-LD the site prints (docs/07): Organization (or Person) and
 * WebSite on the home page, BlogPosting on posts, BreadcrumbList on every page with a trail, and
 * FAQPage for the questions-and-answers block. Each returns one node as an array; printing goes
 * through {@see JsonLd}, which escapes `<`, `>` and `&` so no text can
 * close the script tag.
 *
 * Nodes of a page are printed together as one `@graph`, so they carry no `@context` of their
 * own; the FAQ block prints its node alone and adds `@context` itself.
 */
final class StructuredData
{
    public const CONTEXT = 'https://schema.org';

    /** Google shows at most this many characters of a headline. */
    private const HEADLINE_MAX = 110;

    /**
     * The organization or person the site speaks for.
     *
     * @param  array{name: string, url: string, logo: MediaImage|null, description: string|null, email: string|null, telephone: string|null, address: string|null, same_as: list<string>}  $site
     * @return array<string, mixed>
     */
    public static function publisher(string $entityType, array $site): array
    {
        $isPerson = $entityType === SeoSettings::PERSON;
        $node = [
            '@type' => $isPerson ? 'Person' : 'Organization',
            '@id' => self::publisherId($entityType, $site['url']),
            'name' => $site['name'],
            'url' => $site['url'],
        ];

        if ($site['logo'] !== null) {
            $node[$isPerson ? 'image' : 'logo'] = self::image($site['logo']);
        }
        if ($site['description'] !== null) {
            $node['description'] = $site['description'];
        }
        if ($site['email'] !== null) {
            $node['email'] = $site['email'];
        }
        if ($site['telephone'] !== null) {
            $node['telephone'] = $site['telephone'];
        }
        if (! $isPerson && $site['address'] !== null) {
            $node['address'] = $site['address'];
        }
        if ($site['same_as'] !== []) {
            $node['sameAs'] = $site['same_as'];
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(string $name, string $url, string $language, ?string $description, string $publisherId): array
    {
        return array_filter([
            '@type' => 'WebSite',
            '@id' => $url.'#website',
            'url' => $url,
            'name' => $name,
            'description' => $description,
            'inLanguage' => $language,
            'publisher' => ['@id' => $publisherId],
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * A blog post.
     *
     * @param  array{name: string, url: string|null}|null  $author
     * @return array<string, mixed>
     */
    public static function article(
        string $url,
        string $headline,
        ?string $description,
        ?MediaImage $image,
        ?string $published,
        ?string $modified,
        string $language,
        ?array $author,
        string $publisherId,
    ): array {
        $node = [
            '@type' => 'BlogPosting',
            '@id' => $url.'#article',
            'mainEntityOfPage' => $url,
            'headline' => mb_substr($headline, 0, self::HEADLINE_MAX, 'UTF-8'),
            'inLanguage' => $language,
            'publisher' => ['@id' => $publisherId],
        ];
        if ($description !== null) {
            $node['description'] = $description;
        }
        if ($image !== null) {
            $node['image'] = [self::image($image)];
        }
        if ($published !== null) {
            $node['datePublished'] = $published;
        }
        if ($modified !== null) {
            $node['dateModified'] = $modified;
        }
        if ($author !== null) {
            $node['author'] = array_filter(['@type' => 'Person', 'name' => $author['name'], 'url' => $author['url']]);
        }

        return $node;
    }

    /**
     * The breadcrumb trail; the last item (the page itself, shown without a link) gets the
     * page's own address.
     *
     * @param  list<array{label: string, url: string|null}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumbList(array $items, string $currentUrl): array
    {
        $elements = [];
        foreach ($items as $index => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['label'],
                'item' => $item['url'] ?? $currentUrl,
            ];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $elements];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $items  the answer as plain text
     * @return array<string, mixed>
     */
    public static function faqPage(array $items): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $items),
        ];
    }

    /**
     * Nodes printed as one script.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    public static function graph(array $nodes): array
    {
        return ['@context' => self::CONTEXT, '@graph' => $nodes];
    }

    public static function publisherId(string $entityType, string $homeUrl): string
    {
        return $homeUrl.($entityType === SeoSettings::PERSON ? '#person' : '#organization');
    }

    /**
     * @return array<string, mixed>
     */
    private static function image(MediaImage $image): array
    {
        return array_filter([
            '@type' => 'ImageObject',
            'url' => AbsoluteUrl::of($image->url),
            'width' => $image->width,
            'height' => $image->height,
        ], fn (mixed $value): bool => $value !== null);
    }
}
