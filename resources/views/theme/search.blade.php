{{-- Search: the form, then the matching pages and posts. $seo marks the page noindex, follow. --}}
@extends('theme::layouts.base')

@section('title', $title)

@section('content')
    @include('theme::partials.breadcrumbs')

    <header class="archive-header">
        <h1>{{ $heading }}</h1>
        @include('theme::partials.search-form', ['query' => $query])
    </header>

    @if ($query !== '')
        @if (($total ?? 0) > 0)
            <p class="search-count" role="status">{{ trans_choice(':count result|:count results', $total, ['count' => $count]) }}</p>
        @endif
        @include('theme::partials.entry-list', ['empty' => __('Nothing matched your search. Try other words.')])
    @endif
@endsection
