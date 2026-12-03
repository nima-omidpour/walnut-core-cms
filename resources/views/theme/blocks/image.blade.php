{{-- Image block. $image is the media library item (MediaImage), null when it no longer exists. --}}
@if ($image)
<figure class="wb-block wb-image wb-size-{{ $block->string('size') }}">
    @if ($block->string('link') !== '')<a href="{{ $block->string('link') }}">@endif
    <img src="{{ $image->url }}"@if ($image->srcset) srcset="{{ $image->srcset }}" sizes="(min-width: 70rem) 70rem, 100vw"@endif @if ($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}"@endif alt="{{ $alt }}" loading="lazy" decoding="async">
    @if ($block->string('link') !== '')</a>@endif
    @if ($block->plainText('caption') !== '')
    <figcaption>{{ $block->richText('caption') }}</figcaption>
    @endif
</figure>
@endif
