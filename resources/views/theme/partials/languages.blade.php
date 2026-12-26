{{-- Language switcher: plain links, nothing on a one-language site. A language without a
     translation of this page links to its home page. --}}
@php($languages = $theme->languages())
@if ($languages !== [])
    <nav class="site-languages" aria-label="{{ __('Languages') }}">
        <ul>
            @foreach ($languages as $language)
                <li><a href="{{ $language['url'] }}" lang="{{ $language['code'] }}" dir="{{ $language['direction'] }}" hreflang="{{ $language['code'] }}" @if ($language['current']) aria-current="true" @endif>{{ $language['label'] }}</a></li>
            @endforeach
        </ul>
    </nav>
@endif
