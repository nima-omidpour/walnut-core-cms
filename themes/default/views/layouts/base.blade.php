<!doctype html>
<html lang="{{ $theme->lang() }}" dir="{{ $theme->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') | {{ $site['name'] }}@else{{ $site['name'] }}@endif</title>
    @if ($stylesheet = $theme->asset('css/theme.css'))
        <link rel="stylesheet" href="{{ $stylesheet }}">
    @endif
    @stack('head')
    {{ $theme->head() }}
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    @include('theme::partials.header')
    <main id="content" class="site-main">
        <div class="container">
            @yield('content')
        </div>
    </main>
    @include('theme::partials.footer')
    {{ $theme->footer() }}
</body>
</html>
