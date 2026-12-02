<header class="site-header">
    <div class="container site-header__inner">
        <div>
            <a class="site-title" href="{{ url('/') }}">{{ $site['name'] }}</a>
            @if ($site['tagline'])
                <p class="site-tagline">{{ $site['tagline'] }}</p>
            @endif
        </div>
        @php($primary = $theme->menu('primary'))
        @if ($primary !== [])
            <nav class="site-nav" aria-label="{{ __('Main menu') }}">
                <ul>
                    @foreach ($primary as $item)
                        <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</header>
