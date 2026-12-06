{{-- One entry in a list. $card is an App\Core\Site\View\EntryCard: plain text and URLs only. --}}
<article class="entry-card">
    @if ($card->image !== null)
        <a class="entry-card__image" href="{{ $card->url }}" tabindex="-1" aria-hidden="true">
            <img src="{{ $card->image->url }}"@if ($card->image->srcset) srcset="{{ $card->image->srcset }}" sizes="(min-width: 48rem) 16rem, 100vw"@endif @if ($card->image->width && $card->image->height) width="{{ $card->image->width }}" height="{{ $card->image->height }}"@endif alt=""@if ($eager ?? false) fetchpriority="high"@else loading="lazy"@endif decoding="async">
        </a>
    @endif
    <div class="entry-card__body">
        <h2 class="entry-card__title"><a href="{{ $card->url }}">{{ $card->title }}</a></h2>
        @if ($card->date !== null || $card->authorName !== null)
            <p class="entry-meta">
                @if ($card->date !== null)
                    <time datetime="{{ $card->datetime }}">{{ $card->date }}</time>
                @endif
                @if ($card->authorName !== null && $card->authorUrl !== null)
                    <span>{{ __('By') }} <a href="{{ $card->authorUrl }}">{{ $card->authorName }}</a></span>
                @endif
            </p>
        @endif
        @if ($card->excerpt !== null)
            <p class="entry-card__excerpt">{{ $card->excerpt }}</p>
        @endif
    </div>
</article>
