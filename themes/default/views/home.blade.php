{{-- Home page when it shows the latest posts (a chosen front page uses theme::entry instead).
     Data from BuildListPage::latest(): $cards, $pages and $title. --}}
@extends('theme::layouts.base')

{{-- Tells the header that this page shows the tagline in its hero, so it is not shown twice. --}}
@section('hero', 'true')

@section('content')
    <section class="hero">
        <h1>{{ $site['name'] }}</h1>
        @if ($site['tagline'])
            <p class="hero__lead">{{ $site['tagline'] }}</p>
        @endif
    </section>

    @if ($cards !== [])
        <h2 class="section-title">{{ __('Latest posts') }}</h2>
    @endif
    @include('theme::partials.entry-list', ['empty' => __('Your site is ready. Content you publish will appear here.')])
@endsection
