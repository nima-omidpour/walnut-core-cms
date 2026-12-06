<header>
    <a href="{{ url('/') }}">
        @if ($site['logo'] !== null)
            <img src="{{ $site['logo']->url }}" @if ($site['logo']->width && $site['logo']->height) width="{{ $site['logo']->width }}" height="{{ $site['logo']->height }}"@endif alt="{{ $site['name'] }}">
        @else
            {{ $site['name'] }}
        @endif
    </a>
</header>
