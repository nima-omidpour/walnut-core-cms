{{-- Video block. $embedUrl is built from the provider and the checked id, never stored embed code. --}}
<figure class="wb-block wb-video">
    <div class="wb-video-frame">
        <iframe src="{{ $embedUrl }}" title="{{ $title }}" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"></iframe>
    </div>
    @if ($block->string('caption') !== '')
    <figcaption>{{ $block->string('caption') }}</figcaption>
    @endif
</figure>
