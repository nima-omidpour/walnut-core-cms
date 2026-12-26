<header @class([
    'site-header',
    'site-header--centered' => $theme->setting('header_style') === 'centered',
    'site-header--sticky' => $theme->setting('sticky_header') === true,
])>
    <div class="container site-header__inner">
        <div class="site-brand">
            <a class="site-title" href="{{ $theme->url('/') }}">
                @if ($site['logo'] !== null)
                    <img class="site-logo" src="{{ $site['logo']->url }}" @if ($site['logo']->width && $site['logo']->height) width="{{ $site['logo']->width }}" height="{{ $site['logo']->height }}"@endif alt="{{ $site['name'] }}">
                @else
                    {{ $site['name'] }}
                @endif
            </a>
            @if ($site['tagline'] && ! View::hasSection('hero'))
                <p class="site-tagline">{{ $site['tagline'] }}</p>
            @endif
        </div>
        @php($primary = $theme->menu('primary'))
        @if ($primary !== [])
            <nav class="site-nav" aria-label="{{ __('Main menu') }}">
                @include('theme::partials.menu-list', ['items' => $primary])
            </nav>
        @endif
        @include('theme::partials.languages')
    </div>
</header>
