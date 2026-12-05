{{-- Search: the form, then the matching pages and posts. Search pages are never indexed. --}}
@extends('theme::layouts.base')

@section('title', $title)

@push('head')
    <meta name="robots" content="noindex, follow">
@endpush

@section('content')
    @include('theme::partials.breadcrumbs')

    <header class="archive-header">
        <h1>{{ $heading }}</h1>
        @include('theme::partials.search-form', ['query' => $query])
    </header>

    @if ($query !== '')
        @include('theme::partials.entry-list', ['empty' => __('Nothing matched your search. Try other words.')])
    @endif
@endsection
