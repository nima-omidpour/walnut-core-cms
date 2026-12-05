{{-- "You are here": $breadcrumbs is a list of ['label', 'url'] from the Site module; the last item
     is the current page and has no link. Nothing is printed for the home page. --}}
@if (($breadcrumbs ?? []) !== [])
    <nav class="breadcrumbs" aria-label="{{ __('Breadcrumbs') }}">
        <ol>
            @foreach ($breadcrumbs as $crumb)
                <li>
                    @if ($crumb['url'] !== null)
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
