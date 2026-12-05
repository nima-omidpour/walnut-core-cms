{{-- One entry. Task 1.8 uses it for previews; task 1.15 adds the public page and post templates.
     $content is sanitised renderer output (an HtmlString), so {{ }} prints it as HTML. --}}
@extends('theme::layouts.base')

@section('title', $title)

@if ($preview ?? false)
    @push('head')
        <meta name="robots" content="noindex, nofollow">
    @endpush
@endif

@section('content')
    <article class="entry">
        @if ($preview ?? false)
            <p class="entry__preview-notice" role="status">
                {{ ($autosaved ?? false) ? __('Preview of your unsaved changes. Visitors do not see this yet.') : __('Preview. Visitors see this page only once it is published.') }}
            </p>
        @endif
        <h1 class="entry__title">{{ $title }}</h1>
        <div class="entry__content">{{ $content }}</div>
    </article>
@endsection
