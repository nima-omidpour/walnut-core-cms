<?php

declare(strict_types=1);

namespace App\Core\Site\Support;

use App\Core\I18n\SiteUrl;

/**
 * The visible "you are here" trail of a public page, starting at the home page. The last item is
 * the page itself and has no link. Structured data for it (BreadcrumbList) comes with the SEO
 * module (task 1.16), built from the same items.
 */
final class Breadcrumbs
{
    /** @var list<array{label: string, url: string|null}> */
    private array $items = [];

    public static function start(): self
    {
        return (new self)->add(__('Home'), SiteUrl::to('/'));
    }

    public function add(string $label, ?string $url = null): self
    {
        $this->items[] = ['label' => $label, 'url' => $url];

        return $this;
    }

    /**
     * @return list<array{label: string, url: string|null}>
     */
    public function items(): array
    {
        $items = $this->items;
        $last = array_key_last($items);
        if ($last !== null) {
            $items[$last]['url'] = null;
        }

        return $items;
    }
}
