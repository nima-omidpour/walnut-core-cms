<!doctype html>
<html lang="{{ $theme->lang() }}" dir="{{ $theme->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Title, description, canonical, robots, Open Graph and JSON-LD (task 1.16). --}}
    <x-seo :page="$seo ?? null" />
    @if ($stylesheet = $theme->asset('css/theme.css'))
        <link rel="stylesheet" href="{{ $stylesheet }}">
    @endif
    @stack('head')
    {{ $theme->head() }}
</head>
<body class="font-{{ $theme->setting('font') ?? 'vazirmatn' }}">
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
