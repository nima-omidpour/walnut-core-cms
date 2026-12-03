{{-- Gallery block. $images: list of { image: MediaImage, alt, caption } that still exist. --}}
@if ($images !== [])
<figure class="wb-block wb-gallery wb-gallery-{{ $block->integer('columns') }}">
    <ul class="wb-gallery-grid">
        @foreach ($images as $item)
        <li>
            <img src="{{ $item['image']->url }}"@if ($item['image']->srcset) srcset="{{ $item['image']->srcset }}" sizes="(min-width: 40rem) 33vw, 100vw"@endif @if ($item['image']->width && $item['image']->height) width="{{ $item['image']->width }}" height="{{ $item['image']->height }}"@endif alt="{{ $item['alt'] }}" loading="lazy" decoding="async">
            @if ($item['caption'] !== '')<span class="wb-gallery-caption">{{ $item['caption'] }}</span>@endif
        </li>
        @endforeach
    </ul>
</figure>
@endif
