{{-- A list of entry cards with its page links, or a short message when it is empty. --}}
@if ($cards === [])
    <p class="empty-state">{{ $empty ?? __('Nothing has been published here yet.') }}</p>
@else
    <div class="entry-list">
        @foreach ($cards as $card)
            {{-- The first card's image is usually the largest thing on screen: load it at once. --}}
            @include('theme::partials.entry-card', ['card' => $card, 'eager' => $loop->first])
        @endforeach
    </div>
    @include('theme::partials.pagination', ['pages' => $pages])
@endif
