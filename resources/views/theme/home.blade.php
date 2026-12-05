{{-- Home page when it shows the latest posts (a chosen front page uses theme::entry instead).
     Data from BuildListPage::latest(): $cards, $pages and $title. --}}
@extends('theme::layouts.base')

@if (($paginator?->currentPage() ?? 1) > 1)
    @section('title', $title)
@endif

@section('content')
    <h1>{{ $site['name'] }}</h1>
    @include('theme::partials.entry-list', ['empty' => __('Your site is ready. Content you publish will appear here.')])
@endsection
