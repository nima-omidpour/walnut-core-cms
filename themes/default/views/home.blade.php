@extends('theme::layouts.base')

@section('content')
    <section class="hero">
        <h1>{{ $site['name'] }}</h1>
        @if ($site['tagline'])
            <p class="hero__lead">{{ $site['tagline'] }}</p>
        @endif
        <p>{{ __('Your site is ready. Content you publish will appear here.') }}</p>
    </section>
@endsection
