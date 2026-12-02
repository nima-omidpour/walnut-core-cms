<footer class="site-footer">
    <div class="container site-footer__inner">
        @php($links = $theme->menu('footer'))
        @if ($links !== [])
            <nav aria-label="{{ __('Footer menu') }}">
                <ul>
                    @foreach ($links as $item)
                        <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <p>© {{ $theme->year() }} {{ $site['name'] }}</p>
    </div>
</footer>
