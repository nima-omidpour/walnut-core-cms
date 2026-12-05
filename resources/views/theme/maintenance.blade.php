{{-- Maintenance mode: sent with status 503 to visitors who are not signed in
     (App\Core\Site\Http\Middleware\ShowMaintenancePage). $message is the text from the settings. --}}
@extends('theme::layouts.base')

@section('title', __('Back soon'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="maintenance">
        <h1>{{ __('Back soon') }}</h1>
        <p>{{ $message ?? __('The site is being updated. Please come back in a little while.') }}</p>
    </section>
@endsection
