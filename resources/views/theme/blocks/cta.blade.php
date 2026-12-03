{{-- Call to action block. The button shows only with both text and a link. --}}
<section class="wb-block wb-cta wb-cta-{{ $block->string('tone') }}">
    @if ($block->string('title') !== '')
    <p class="wb-cta-title">{{ $block->string('title') }}</p>
    @endif
    @if ($block->plainText('text') !== '')
    <p class="wb-cta-text">{{ $block->richText('text') }}</p>
    @endif
    @if ($block->string('button_label') !== '' && $block->string('button_url') !== '')
    <a class="wb-button wb-button-primary" href="{{ $block->string('button_url') }}"@if ($block->boolean('new_tab')) target="_blank" rel="noopener noreferrer"@endif>{{ $block->string('button_label') }}</a>
    @endif
</section>
