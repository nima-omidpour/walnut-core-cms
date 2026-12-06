<?php

declare(strict_types=1);

namespace App\Core\Seo\Actions;

use App\Core\Settings\Groups\SeoSettings;
use App\Core\Settings\SettingsManager;

/**
 * The text of `/robots.txt` (task 1.18): the editor's text from the search engine settings, or
 * these defaults (keep crawlers out of the admin, its API and search results). The sitemap
 * address is added unless the text already names one.
 */
final class BuildRobotsTxt
{
    public const DEFAULT = "User-agent: *\nDisallow: /admin\nDisallow: /api\nDisallow: /search";

    public function __construct(private readonly SettingsManager $settings) {}

    public function handle(): string
    {
        $saved = $this->settings->get(SeoSettings::name(), 'robots_txt');
        $text = is_string($saved) && trim($saved) !== '' ? trim(str_replace("\r\n", "\n", $saved)) : self::DEFAULT;

        if (preg_match('/^\s*sitemap\s*:/im', $text) !== 1) {
            $text .= "\n\nSitemap: ".rtrim((string) config('app.url'), '/').'/'.BuildSitemaps::INDEX;
        }

        return $text."\n";
    }
}
