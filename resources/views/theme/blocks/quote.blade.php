{{-- Quote block. --}}
<figure class="wb-block wb-quote">
    <blockquote>{{ $block->richText('text') }}</blockquote>
    @if ($block->string('citation') !== '')
    <figcaption>{{ $block->string('citation') }}</figcaption>
    @endif
</figure>
