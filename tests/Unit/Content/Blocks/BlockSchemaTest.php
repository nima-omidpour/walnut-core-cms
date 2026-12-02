<?php

declare(strict_types=1);

use App\Core\Content\Blocks\BlockValidator;
use App\Core\Content\Blocks\SafeUrl;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    app()->setLocale('en');
    registerTestBlocks();
});

/**
 * @param  array<mixed>  $blocks
 * @param  array<mixed>  $stored
 * @return array<string, list<string>>
 */
function blockErrors(array $blocks, array $stored = []): array
{
    return app(BlockValidator::class)->validate($blocks, $stored)->errors;
}

describe('a valid document', function (): void {
    it('is stored with every field, in field order, and defaults for missing ones', function (): void {
        $result = app(BlockValidator::class)->validate([
            blockNode('heading', ['text' => richText('سلام'), 'level' => 3], id: 'heading-0001'),
            blockNode('button', ['url' => '/contact', 'label' => 'تماس'], id: 'button-0001'),
        ]);

        expect($result->isValid())->toBeTrue()
            ->and($result->blocks)->toBe([
                ['id' => 'heading-0001', 'type' => 'heading', 'v' => 1, 'attrs' => [
                    'level' => 3, 'text' => [['type' => 'text', 'text' => 'سلام']], 'anchor' => '',
                ]],
                ['id' => 'button-0001', 'type' => 'button', 'v' => 1, 'attrs' => [
                    'label' => 'تماس', 'url' => '/contact', 'style' => 'primary', 'align' => 'start', 'new_tab' => false,
                ]],
            ]);
    });

    it('keeps rich text formatting and links, and drops empty mark lists', function (): void {
        $text = [
            ['type' => 'text', 'text' => 'بخش ', 'marks' => []],
            ['type' => 'text', 'text' => 'مهم', 'marks' => [['type' => 'bold'], ['type' => 'italic']]],
            ['type' => 'hardBreak'],
            ['type' => 'text', 'text' => 'درباره ما', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/about', 'target' => '_blank']]]],
        ];

        $result = app(BlockValidator::class)->validate([blockNode('heading', ['text' => $text])]);

        expect($result->errors)->toBe([])
            ->and($result->blocks[0]['attrs']['text'])->toBe([
                ['type' => 'text', 'text' => 'بخش '],
                ['type' => 'text', 'text' => 'مهم', 'marks' => [['type' => 'bold'], ['type' => 'italic']]],
                ['type' => 'hardBreak'],
                ['type' => 'text', 'text' => 'درباره ما', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/about', 'target' => '_blank']]]],
            ]);
    });

    it('accepts Persian anchors and container blocks with allowed children', function (): void {
        expect(blockErrors([
            blockNode('heading', ['anchor' => 'سوالات-متداول']),
            blockNode('test/row', [], [blockNode('heading'), blockNode('button')]),
        ]))->toBe([]);
    });
});

describe('a block', function (): void {
    it('must be an object with an id, a type and attributes', function (): void {
        expect(blockErrors(['heading', [], [1, 2]]))->toBe([
            'content.0' => ['Each block must be an object with an id, a type and attributes.'],
            'content.1' => ['Each block must be an object with an id, a type and attributes.'],
            'content.2' => ['Each block must be an object with an id, a type and attributes.'],
        ]);
    });

    it('needs a well-formed id that no other block has', function (): void {
        $errors = blockErrors([
            blockNode('heading', id: 'short'),
            blockNode('heading', id: 'has spaces in it'),
            blockNode('heading', id: 'same-id-01'),
            blockNode('test/row', [], [blockNode('heading', id: 'same-id-01')]),
        ]);

        expect(array_keys($errors))->toBe(['content.0.id', 'content.1.id', 'content.3.children.0.id'])
            ->and($errors['content.3.children.0.id'])->toBe(['Two blocks have the same id.']);
    });

    it('must be of a registered type', function (): void {
        expect(blockErrors([blockNode('slider')]))->toBe(['content.0.type' => ['This block type is not available.']]);
    });

    it('must be at the current version, and a newer one is refused', function (): void {
        $errors = blockErrors([blockNode('heading', v: 2), blockNode('heading', v: 0), ['id' => 'no-version-1', 'type' => 'heading', 'attrs' => []]]);

        expect($errors)->toBe([
            'content.0.v' => ['This block was saved by a newer version of the site. Update the site or remove the block.'],
            'content.1.v' => ['The block version is not valid.'],
            'content.2.v' => ['The block version is not valid.'],
        ]);
    });

    it('refuses keys that are not part of a block or of its fields', function (): void {
        $block = blockNode('heading', ['text' => richText('x'), 'colour' => 'red']);
        $block['html'] = '<script>';

        expect(blockErrors([$block]))->toBe([
            'content.0.html' => ['This field is not part of a block.'],
            'content.0.attrs.colour' => ['This field is not part of this block.'],
        ]);
    });

    it('cannot hold children unless it is a container', function (): void {
        expect(blockErrors([blockNode('heading', [], [blockNode('button')])]))
            ->toBe(['content.0.children' => ['This block cannot contain other blocks.']]);
    });

    it('holds only the children its type allows, and no more of them than its limit', function (): void {
        $errors = blockErrors([
            blockNode('test/row', [], [blockNode('heading'), blockNode('heading'), blockNode('heading'), blockNode('heading')]),
            blockNode('test/row', [], [blockNode('slider')]),
        ]);

        expect($errors)->toHaveKey('content.0.children', ['This block may not hold more than 3 blocks.'])
            ->and($errors)->toHaveKey('content.1.children.0.type', ['This block type is not available.']);
    });

    it('may not be nested more than four levels deep', function (): void {
        $tooDeep = blockNode('test/row', [], [blockNode('test/row', [], [blockNode('test/row', [], [blockNode('test/row', [], [blockNode('heading')])])])]);

        expect(blockErrors([$tooDeep]))->toBe([
            'content.0.children.0.children.0.children.0.children' => ['Blocks may not be nested more than 4 levels deep.'],
        ]);
    });

    it('limits a document to 2000 blocks, nested ones included', function (): void {
        $rows = array_map(fn () => blockNode('test/row', [], [blockNode('heading'), blockNode('heading')]), range(1, 667));

        expect(blockErrors($rows))->toBe(['content' => ['The content may not have more than 2000 blocks.']])
            ->and(blockErrors(array_slice($rows, 0, 666)))->toBe([]);
    });
});

describe('fields', function (): void {
    it('check types strictly: no numbers as strings and no strings as numbers', function (): void {
        expect(blockErrors([
            blockNode('heading', ['level' => '2']),
            blockNode('button', ['new_tab' => 'yes', 'label' => 12]),
        ]))->toBe([
            'content.0.attrs.level' => ['This field is not one of the allowed values.'],
            'content.1.attrs.label' => ['This field must be text.'],
            'content.1.attrs.new_tab' => ['This field must be true or false.'],
        ]);
    });

    it('check enum options, lengths and patterns', function (): void {
        expect(blockErrors([
            blockNode('heading', ['level' => 1, 'anchor' => 'has space']),
            blockNode('button', ['style' => 'huge', 'label' => str_repeat('ب', 101)]),
            blockNode('heading', ['text' => richText(str_repeat('a', 301))]),
        ]))->toBe([
            'content.0.attrs.level' => ['This field is not one of the allowed values.'],
            'content.0.attrs.anchor' => ['This field is not in the right format.'],
            'content.1.attrs.label' => ['This field may not be longer than 100 characters.'],
            'content.1.attrs.style' => ['This field is not one of the allowed values.'],
            'content.2.attrs.text' => ['This field may not be longer than 300 characters.'],
        ]);
    });

    it('refuse control characters and line breaks in one-line text', function (): void {
        expect(blockErrors([blockNode('button', ['label' => "a\nb"]), blockNode('button', ['label' => "a\u{0000}"])]))
            ->toHaveKeys(['content.0.attrs.label', 'content.1.attrs.label']);
    });
});

describe('links', function (): void {
    it('allow http(s), mailto:, tel: and links on this site', function (string $url): void {
        expect(blockErrors([blockNode('button', ['label' => 'x', 'url' => $url])]))->toBe([]);
    })->with([
        'https' => 'https://example.com/fa/درباره',
        'http' => 'http://example.com',
        'mailto' => 'mailto:info@example.com',
        'tel' => 'tel:+982112345678',
        'path' => '/about',
        'anchor' => '#faq',
        'query' => '?page=2',
    ]);

    it('refuse other schemes, in any case and with hidden characters', function (string $url): void {
        expect(blockErrors([blockNode('button', ['label' => 'x', 'url' => $url])]))->toHaveKey('content.0.attrs.url');
    })->with([
        'javascript' => 'javascript:alert(1)',
        'mixed case' => 'JaVaScRiPt:alert(1)',
        'leading space' => '  javascript:alert(1)',
        'tab inside' => "java\tscript:alert(1)",
        'newline inside' => "java\nscript:alert(1)",
        'entity encoded' => 'javascript&#58;alert(1)',
        'data' => 'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==',
        'vbscript' => 'VBScript:msgbox(1)',
        'relative without slash' => 'about',
        'scheme only' => 'https://',
        'null byte' => "/about\u{0000}",
    ]);

    it('are checked in rich text too', function (): void {
        $text = [['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)', 'target' => null]]]]];

        expect(blockErrors([blockNode('heading', ['text' => $text])]))->toBe([
            'content.0.attrs.text' => ['This link is not allowed. Use an http(s), mailto: or tel: link, or a path on this site.'],
        ]);
    });

    it('match the admin check for the same addresses', function (): void {
        expect(SafeUrl::isAllowed('/'))->toBeTrue()
            ->and(SafeUrl::isAllowed(''))->toBeFalse()
            ->and(SafeUrl::isAllowed('https://'.str_repeat('a', 2048)))->toBeFalse();
    });
});

describe('rich text', function (): void {
    it('refuses what the editor cannot produce', function (mixed $text): void {
        expect(blockErrors([blockNode('heading', ['text' => $text])]))
            ->toBe(['content.0.attrs.text' => ['The formatted text is not valid.']]);
    })->with([
        'a string' => ['<b>hi</b>'],
        'an html node' => [[['type' => 'html', 'html' => '<script>alert(1)</script>']]],
        'an empty text node' => [[['type' => 'text', 'text' => '']]],
        'extra keys' => [[['type' => 'text', 'text' => 'x', 'attrs' => ['onclick' => 'x']]]],
        'a mark the field does not allow' => [[['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'underline']]]]],
        'an unknown mark' => [[['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'script']]]]],
        'the same mark twice' => [[['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'bold'], ['type' => 'bold']]]]],
        'attributes on bold' => [[['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'bold', 'attrs' => ['class' => 'x']]]]]],
        'extra link attributes' => [[['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/', 'target' => null, 'onclick' => 'x']]]]]],
        'a link target other than _blank' => [[['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/', 'target' => '_parent']]]]]],
        'a line break in text' => [[['type' => 'text', 'text' => "a\nb"]]],
    ]);
});

describe('blocks of an unavailable module', function (): void {
    it('are kept exactly as stored when sent back unchanged', function (): void {
        $stored = [
            blockNode('heading', ['text' => richText('x')], id: 'heading-0001'),
            ['id' => 'slider-00001', 'type' => 'gallery/slider', 'v' => 4, 'attrs' => ['speed' => 3]],
        ];
        // The editor sends the same block back, keys in another order.
        $submitted = [
            blockNode('heading', ['text' => richText('y')], id: 'heading-0001'),
            ['type' => 'gallery/slider', 'attrs' => ['speed' => 3], 'v' => 4, 'id' => 'slider-00001'],
        ];

        $result = app(BlockValidator::class)->validate($submitted, $stored);

        expect($result->errors)->toBe([])
            ->and($result->blocks[1])->toBe($stored[1]);
    });

    it('are refused when changed or new', function (): void {
        $stored = [['id' => 'slider-00001', 'type' => 'gallery/slider', 'v' => 4, 'attrs' => ['speed' => 3]]];

        expect(blockErrors([['id' => 'slider-00001', 'type' => 'gallery/slider', 'v' => 4, 'attrs' => ['speed' => 9]]], $stored))
            ->toBe(['content.0.type' => ['This block type is not available.']])
            ->and(blockErrors([['id' => 'slider-00002', 'type' => 'gallery/slider', 'v' => 4, 'attrs' => ['speed' => 3]]], $stored))
            ->toBe(['content.0.type' => ['This block type is not available.']]);
    });
});
