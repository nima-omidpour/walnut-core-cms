{{-- A list of posts: the blog, a category or tag, an author, a Jalali year or month.
     Data from App\Core\Site\Actions\BuildListPage: $heading, $title, $description, $cards,
     $pages and $breadcrumbs. --}}
@extends('theme::layouts.base')

@section('title', $title)

@section('content')
    @include('theme::partials.breadcrumbs')

    <header class="archive-header">
        <h1>{{ $heading }}</h1>
        @if ($description !== null)
            <p class="archive-header__description">{{ $description }}</p>
        @endif
    </header>

    @include('theme::partials.entry-list')
@endsection
