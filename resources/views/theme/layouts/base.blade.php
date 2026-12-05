{{-- Core fallback layout: used only for views no theme provides, or when no theme is usable. --}}
<!doctype html>
<html lang="{{ $theme->lang() }}" dir="{{ $theme->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') | {{ $site['name'] }}@else{{ $site['name'] }}@endif</title>
    @stack('head')
    {{ $theme->head() }}
</head>
<body>
    @include('theme::partials.header')
    <main id="content">
        @yield('content')
    </main>
    @include('theme::partials.footer')
    {{ $theme->footer() }}
</body>
</html>
