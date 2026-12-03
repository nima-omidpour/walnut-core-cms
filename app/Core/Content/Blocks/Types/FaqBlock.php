<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichText;
use App\Core\Content\Blocks\RichTextMark;
use App\Core\Content\Support\JsonLd;
use Illuminate\Support\HtmlString;

/**
 * Questions and answers; the renderer (task 1.7) also adds FAQPage structured data.
 *
 * attrs: { items: [{ question, answer: rich text }] }
 */
final class FaqBlock extends BlockType
{
    public const MAX_ITEMS = 50;

    public function name(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return __('Questions and answers');
    }

    public function category(): string
    {
        return 'widgets';
    }

    protected function defineFields(): array
    {
        return [
            Field::list('items', [
                Field::string('question')->max(300)->required()->label(__('Question')),
                Field::richText('answer')
                    ->max(5000)
                    ->marks([RichTextMark::Bold, RichTextMark::Italic, RichTextMark::Link])
                    ->label(__('Answer')),
            ])->max(self::MAX_ITEMS)->label(__('Questions')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return $this->items($block) === [];
    }

    public function viewData(BlockView $block): array
    {
        $items = $this->items($block);

        return [
            'items' => $items,
            // FAQPage structured data (docs/07: encoded so `</script>` in a question is harmless).
            'jsonLd' => JsonLd::script([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['plain']],
                ], $items),
            ]),
        ];
    }

    /**
     * Items with a question, ready for the view: the answer as HTML and as plain text.
     *
     * @return list<array{question: string, answer: HtmlString, plain: string}>
     */
    private function items(BlockView $block): array
    {
        $items = [];
        foreach ($block->items('items') as $item) {
            $question = is_string($item['question'] ?? null) ? trim($item['question']) : '';
            $answer = is_array($item['answer'] ?? null) ? $item['answer'] : [];
            if ($question !== '') {
                $items[] = ['question' => $question, 'answer' => RichText::toHtml($answer), 'plain' => RichText::plainText($answer)];
            }
        }

        return $items;
    }
}
