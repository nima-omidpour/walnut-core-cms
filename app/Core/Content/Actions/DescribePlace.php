<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\MapSource;
use App\Core\I18n\Locale;
use Illuminate\Contracts\Container\Container;
use Throwable;

/**
 * What the map of a field knows about a picked place (ADR 0024), for the fields it may fill in. It
 * only helps with typing: when the map service fails, the answer is empty and nothing else happens.
 */
final class DescribePlace
{
    public function __construct(private readonly Container $container) {}

    /**
     * @return array<string, string> field name => text
     */
    public function handle(ContentField $field, float $latitude, float $longitude, Locale $locale): array
    {
        if ($field->map === null || $field->fills === []) {
            return [];
        }

        try {
            /** @var MapSource $source */
            $source = $this->container->make($field->map);
            $found = $source->valuesAt($latitude, $longitude, $locale);
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        $values = [];
        foreach ($field->fills as $name) {
            // From another site: one line of text and nothing more. The entry's own checks follow on saving.
            $value = trim((string) preg_replace('/\s+/u', ' ', strip_tags($found[$name] ?? '')));
            if ($value !== '') {
                $values[$name] = mb_substr($value, 0, ContentField::TEXT_MAX);
            }
        }

        return $values;
    }
}
