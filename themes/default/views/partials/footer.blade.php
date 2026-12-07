<footer class="site-footer">
    <div class="container site-footer__inner">
        @php($links = $theme->menu('footer'))
        @if ($links !== [])
            <nav aria-label="{{ __('Footer menu') }}">
                @include('theme::partials.menu-list', ['items' => $links])
            </nav>
        @endif
        @if ($footerText = $theme->setting('footer_text'))
            <p>{{ $footerText }}</p>
        @endif
        <p>© {{ $theme->year() }} {{ $site['name'] }}</p>
    </div>
</footer>
