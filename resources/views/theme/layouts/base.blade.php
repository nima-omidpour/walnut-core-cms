{{-- Core fallback layout: used only for views no theme provides, or when no theme is usable. --}}
<!doctype html>
<html lang="{{ $theme->lang() }}" dir="{{ $theme->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Title, description, canonical, robots, Open Graph and JSON-LD (task 1.16). --}}
    <x-seo :page="$seo ?? null" />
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
