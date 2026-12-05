{{-- Page links under a list. $pages comes from PaginationLinks: previous, next and the numbered
     links (a null url without `current` is a gap). Plain links: works without JavaScript. --}}
@if (($pages['pages'] ?? []) !== [])
    <nav class="pagination" aria-label="{{ __('Pages') }}">
        <ul>
            @if ($pages['previous'] !== null)
                <li><a href="{{ $pages['previous'] }}" rel="prev">{{ __('Previous page') }}</a></li>
            @endif
            @foreach ($pages['pages'] as $link)
                <li>
                    @if ($link['current'])
                        <span class="pagination__current" aria-current="page">{{ $link['label'] }}</span>
                    @elseif ($link['url'] === null)
                        <span class="pagination__gap" aria-hidden="true">{{ $link['label'] }}</span>
                    @else
                        <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @endif
                </li>
            @endforeach
            @if ($pages['next'] !== null)
                <li><a href="{{ $pages['next'] }}" rel="next">{{ __('Next page') }}</a></li>
            @endif
        </ul>
    </nav>
@endif
