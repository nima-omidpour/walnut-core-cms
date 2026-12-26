{{-- Not found: sent with status 404 for any public address that has nothing (App\Core\Site\Http\NotFoundPage). --}}
@extends('theme::layouts.base')

@section('title', __('Page not found'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="not-found">
        <h1>{{ __('Page not found') }}</h1>
        <p>{{ __('This address has no page. It may have moved or been removed. Try searching, or go to the home page.') }}</p>
        @include('theme::partials.search-form', ['formId' => 'not-found'])
        <p><a href="{{ $theme->url('/') }}">{{ __('Go to the home page') }}</a></p>
    </section>
@endsection
