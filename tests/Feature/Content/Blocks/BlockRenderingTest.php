<?php

declare(strict_types=1);

use App\Core\Content\Blocks\BlockRenderer;
use App\Core\Themes\ThemeManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

beforeEach(function (): void {
    registerTestBlocks();

    // The test row block's own view, as a module would ship it.
    $moduleViews = themeFixturesPath().'/module-views';
    File::ensureDirectoryExists($moduleViews);
    File::put($moduleViews.'/row.blade.php', '<div class="module-row gap-{{ $block->string(\'gap\') }}">{{ $block->children }}</div>');
    View::addNamespace('blocks-test', $moduleViews);
});

afterEach(fn () => File::deleteDirectory(themeFixturesPath()));

/**
 * Loads a fixture theme with the real core views behind it (resources/views/theme).
 */
function useThemeWithCoreBlocks(string $active): void
{
    useThemes($active);
    config(['walnut.themes.core_views' => resource_path('views/theme')]);
    app(ThemeManager::class)->boot();
}

/**
 * @param  array<mixed>  $blocks
 */
function renderBlocks(array $blocks): string
{
    $html = app(BlockRenderer::class)->render($blocks)->toHtml();

    // Blade's line breaks and indentation do not matter here.
    return trim((string) preg_replace(['/\s+/', '/>\s+</'], [' ', '><'], $html));
}

/** A parent theme overriding both reference blocks, and a child overriding only the heading. */
function themesOverridingBlocks(): void
{
    makeTheme('parent', ['name' => 'Parent', 'version' => '1.0.0'], [
        'blocks.heading' => '<p class="parent-heading" data-level="{{ $block->integer(\'level\') }}">{{ $block->richText(\'text\') }}</p>',
        'blocks.button' => '<span class="parent-button">{{ $block->string(\'label\') }}|{{ $block->string(\'url\') }}</span>',
    ]);
    makeTheme('child', ['name' => 'Child', 'version' => '1.0.0', 'parent' => 'parent'], [
        'blocks.heading' => '<div class="child-heading">{{ $block->plainText(\'text\') }}</div>',
    ]);
}

/** @return list<array<string, mixed>> */
function referenceBlocks(): array
{
    return [
        blockNode('heading', ['level' => 3, 'text' => richText('سلام'), 'anchor' => 'salam']),
        blockNode('button', ['label' => 'تماس', 'url' => '/contact', 'style' => 'outline', 'align' => 'center', 'new_tab' => true]),
    ];
}

describe('core views', function (): void {
    it('render the reference blocks', function (): void {
        useThemeWithCoreBlocks('missing-theme');

        expect(renderBlocks(referenceBlocks()))->toBe(
            '<h3 class="wb-block wb-heading" id="salam">سلام</h3>'
            .'<div class="wb-block wb-buttons wb-align-center"><a class="wb-button wb-button-outline" href="/contact" target="_blank" rel="noopener noreferrer">تماس</a></div>',
        );
    });

    it('render rich text from escaped text, with marks and safe links only', function (): void {
        useThemeWithCoreBlocks('missing-theme');
        $text = [
            ['type' => 'text', 'text' => '<script>alert("x")</script> & '],
            ['type' => 'text', 'text' => 'مهم', 'marks' => [['type' => 'italic'], ['type' => 'bold']]],
            ['type' => 'hardBreak'],
            ['type' => 'text', 'text' => 'لینک', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/a?b=1&c="2"', 'target' => null]]]],
        ];

        expect(renderBlocks([blockNode('heading', ['text' => $text])]))->toBe(
            '<h2 class="wb-block wb-heading">&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; '
            .'<strong><em>مهم</em></strong><br><a href="/a?b=1&amp;c=&quot;2&quot;">لینک</a></h2>',
        );
    });

    it('leave out empty blocks', function (): void {
        useThemeWithCoreBlocks('missing-theme');

        expect(renderBlocks([
            blockNode('heading', ['text' => richText('   ')]),
            blockNode('button', ['label' => 'بدون لینک']),
            blockNode('button', ['url' => '/no-text']),
        ]))->toBe('');
    });

    it('skip unknown, newer and invalid blocks without breaking the page', function (): void {
        useThemeWithCoreBlocks('missing-theme');
        $log = Log::spy();

        $html = renderBlocks([
            ['id' => 'slider-0001', 'type' => 'gallery/slider', 'v' => 1, 'attrs' => []],
            blockNode('heading', ['text' => richText('newer')], v: 5),
            // Stored without going through validation: an unsafe link and a wrong level.
            blockNode('button', ['label' => 'x', 'url' => 'javascript:alert(1)']),
            blockNode('heading', ['level' => 1, 'text' => richText('h1')]),
            'garbage',
            blockNode('heading', ['text' => richText('ok')]),
        ]);

        expect($html)->toBe('<h2 class="wb-block wb-heading">ok</h2>');
        $log->shouldHaveReceived('warning')->twice();
    });

    it('upgrade old blocks before rendering them', function (): void {
        makeTheme('plain', ['name' => 'Plain', 'version' => '1.0.0'], [
            // A slash in the block name becomes a folder.
            'blocks.test.callout' => '<aside class="{{ $block->string(\'tone\') }}">{{ $block->richText(\'text\') }}</aside>',
        ]);
        useThemeWithCoreBlocks('plain');

        expect(renderBlocks([['id' => 'callout-0001', 'type' => 'test/callout', 'v' => 1, 'attrs' => ['type' => 'alert', 'text' => 'هشدار']]]))
            ->toBe('<aside class="warning">هشدار</aside>');
    });
});

describe('theme overrides', function (): void {
    it('replace the core views of both reference blocks', function (): void {
        themesOverridingBlocks();
        useThemeWithCoreBlocks('parent');

        expect(renderBlocks(referenceBlocks()))
            ->toBe('<p class="parent-heading" data-level="3">سلام</p><span class="parent-button">تماس|/contact</span>');
    });

    it('come from the child theme first, then its parent', function (): void {
        themesOverridingBlocks();
        useThemeWithCoreBlocks('child');

        expect(renderBlocks(referenceBlocks()))
            ->toBe('<div class="child-heading">سلام</div><span class="parent-button">تماس|/contact</span>');
    });

    it('fall back to the core views when the theme has none', function (): void {
        makeTheme('bare', ['name' => 'Bare', 'version' => '1.0.0']);
        useThemeWithCoreBlocks('bare');

        expect(renderBlocks(referenceBlocks()))->toStartWith('<h3 class="wb-block wb-heading" id="salam">');
    });

    it('also replace a module block view, which is used when no theme overrides it', function (): void {
        $row = blockNode('test/row', ['gap' => 'large'], [blockNode('heading', ['text' => richText('داخل')])]);

        makeTheme('bare', ['name' => 'Bare', 'version' => '1.0.0']);
        useThemeWithCoreBlocks('bare');
        expect(renderBlocks([$row]))->toBe('<div class="module-row gap-large"><h2 class="wb-block wb-heading">داخل</h2></div>');

        makeTheme('styled', ['name' => 'Styled', 'version' => '1.0.0'], [
            'blocks.test.row' => '<section>{{ $block->children }}</section>',
        ]);
        useThemeWithCoreBlocks('styled');
        expect(renderBlocks([$row]))->toBe('<section><h2 class="wb-block wb-heading">داخل</h2></section>');
    });

    it('leave out a block that has no view anywhere, and render the rest', function (): void {
        useThemeWithCoreBlocks('missing-theme');
        $row = blockNode('test/row', [], [blockNode('heading', ['text' => richText('بله')]), blockNode('test/callout', ['text' => richText('x')], v: 3)]);
        $log = Log::spy();

        expect(renderBlocks([$row]))->toBe('<div class="module-row gap-small"><h2 class="wb-block wb-heading">بله</h2></div>');
        $log->shouldHaveReceived('error')->with('A block has no view to render it.', ['type' => 'test/callout'])->once();
    });
});
