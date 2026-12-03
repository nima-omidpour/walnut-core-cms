<?php

declare(strict_types=1);

use App\Core\Content\Blocks\BlockRenderer;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Themes\ThemeManager;
use Tests\Support\Blocks\FakeMediaResolver;

beforeEach(function (): void {
    app()->setLocale('fa');
    // The shipped default theme has no block views, so the core views render.
    config(['walnut.themes.active' => 'default', 'walnut.video_providers' => ['aparat', 'youtube']]);
    app(ThemeManager::class)->boot();
    app()->instance(MediaResolver::class, new FakeMediaResolver);
});

/**
 * @param  array<mixed>  $blocks
 */
function renderCoreBlocks(array $blocks): string
{
    return app(BlockRenderer::class)->render($blocks)->toHtml();
}

/**
 * One example of every core block, as an editor would save it.
 *
 * @return array<string, list<array<string, mixed>>>
 */
function coreBlockExamples(): array
{
    $link = ['type' => 'link', 'attrs' => ['href' => 'https://example.com/a?b=1&c=2', 'target' => '_blank']];

    return [
        'paragraph' => [blockNode('paragraph', ['text' => [
            ['type' => 'text', 'text' => 'متن '],
            ['type' => 'text', 'text' => 'پررنگ', 'marks' => [['type' => 'bold']]],
            ['type' => 'hardBreak'],
            ['type' => 'text', 'text' => 'لینک', 'marks' => [$link]],
        ]], id: 'paragraph-01')],
        'heading' => [blockNode('heading', ['level' => 2, 'text' => richText('سرتیتر'), 'anchor' => 'معرفی'], id: 'heading-0001')],
        'image' => [blockNode('image', ['media_id' => 3, 'alt' => 'دفتر', 'caption' => richText('زیرنویس'), 'link' => '/about', 'size' => 'wide'], id: 'image-000001')],
        'gallery' => [blockNode('gallery', ['images' => [
            ['media_id' => 1, 'alt' => '', 'caption' => 'یک'],
            ['media_id' => 404, 'alt' => 'حذف‌شده', 'caption' => ''],
            ['media_id' => 2, 'alt' => 'دو', 'caption' => ''],
        ], 'columns' => 2], id: 'gallery-0001')],
        'video' => [blockNode('video', ['provider' => 'aparat', 'video_id' => 'abC12', 'title' => 'معرفی', 'caption' => 'ویدیو'], id: 'video-000001')],
        'video (youtube)' => [blockNode('video', ['provider' => 'youtube', 'video_id' => 'dQw4w9WgXcQ'], id: 'video-000002')],
        'button' => [blockNode('button', ['label' => 'تماس', 'url' => '/contact', 'style' => 'outline', 'align' => 'center', 'new_tab' => false], id: 'button-00001')],
        'columns' => [blockNode('columns', ['layout' => '33-67', 'gap' => 'large', 'stack_on_mobile' => true], [
            blockNode('column', [], [blockNode('paragraph', ['text' => richText('راست')], id: 'paragraph-02')], id: 'column-00001'),
            blockNode('column', [], [], id: 'column-00002'),
        ], id: 'columns-0001')],
        'quote' => [blockNode('quote', ['text' => richText('دانستن کافی نیست'), 'citation' => 'گوته'], id: 'quote-000001')],
        'html' => [blockNode('html', ['html' => '<table><tr><td>یک</td></tr></table><a href="/x" target="_blank">x</a>'], id: 'html-0000001')],
        'faq' => [blockNode('faq', ['items' => [
            ['question' => 'ساعت کاری؟', 'answer' => richText('۹ تا ۱۷')],
            ['question' => 'نشانی؟', 'answer' => [['type' => 'text', 'text' => 'تهران', 'marks' => [['type' => 'bold']]]]],
        ]], id: 'faq-00000001')],
        'cta' => [blockNode('cta', ['title' => 'مشاوره رایگان', 'text' => richText('همین امروز'), 'button_label' => 'تماس', 'button_url' => 'tel:+982100000000', 'new_tab' => false, 'tone' => 'accent'], id: 'cta-00000001')],
        'divider' => [blockNode('divider', ['style' => 'short'], id: 'divider-0001')],
        'divider (space)' => [blockNode('divider', ['style' => 'space'], id: 'divider-0002')],
    ];
}

it('renders each core block with its view', function (array $blocks): void {
    $html = renderCoreBlocks($blocks);

    expect($html)->not->toBe('')->toMatchSnapshot();
})->with(fn () => array_map(fn (array $blocks) => [$blocks], coreBlockExamples()));

it('covers every core block type', function (): void {
    $covered = array_unique(array_map(fn (array $blocks) => $blocks[0]['type'], coreBlockExamples()));

    expect(array_diff(['paragraph', 'heading', 'image', 'gallery', 'video', 'button', 'columns', 'quote', 'html', 'faq', 'cta', 'divider'], $covered))->toBe([]);
});

it('renders nothing for images that are not in the media library', function (): void {
    expect(renderCoreBlocks([
        blockNode('image', ['media_id' => 404]),
        blockNode('gallery', ['images' => [['media_id' => 404, 'alt' => '', 'caption' => '']]]),
    ]))->toBe('');
});

it('renders nothing for empty blocks', function (): void {
    expect(renderCoreBlocks([
        blockNode('paragraph'),
        blockNode('quote'),
        blockNode('html', ['html' => '   ']),
        blockNode('faq'),
        blockNode('cta'),
        blockNode('video'),
        blockNode('image'),
    ]))->toBe('');
});

it('uses the library alt text when the block has none, and a default video title', function (): void {
    $html = renderCoreBlocks([blockNode('image', ['media_id' => 5]), blockNode('video', ['provider' => 'aparat', 'video_id' => 'abC12'])]);

    expect($html)->toContain('alt="تصویر 5"')
        ->and($html)->toContain('title="'.__('Video').'"');
});

it('skips a video whose provider is no longer allowed', function (): void {
    $video = blockNode('video', ['provider' => 'youtube', 'video_id' => 'dQw4w9WgXcQ']);
    config(['walnut.video_providers' => ['aparat']]);

    expect(renderCoreBlocks([$video]))->toBe('');
});
