<header>
    <a href="{{ url('/') }}">
        @if ($site['logo'] !== null)
            <img src="{{ $site['logo']->url }}" alt="{{ $site['name'] }}">
        @else
            {{ $site['name'] }}
        @endif
    </a>
</header>
