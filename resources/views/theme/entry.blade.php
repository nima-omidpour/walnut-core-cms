{{-- One page or post: the public page (task 1.15) and the signed preview (task 1.8).
     $content is sanitised renderer output (an HtmlString), so {{ }} prints it as HTML.
     Public pages also get $breadcrumbs, $image (MediaImage|null), $isFrontPage and, for posts,
     $meta (date, datetime, author, categories, tags); the preview gets $preview and $autosaved. --}}
@extends('theme::layouts.base')

@section('title', $title)

@if ($preview ?? false)
    @push('head')
        <meta name="robots" content="noindex, nofollow">
    @endpush
@endif

@section('content')
    @include('theme::partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []])

    <article class="entry">
        @if ($preview ?? false)
            <p class="entry__preview-notice" role="status">
                {{ ($autosaved ?? false) ? __('Preview of your unsaved changes. Visitors do not see this yet.') : __('Preview. Visitors see this page only once it is published.') }}
            </p>
        @endif

        <header class="entry__header">
            <h1 class="entry__title">{{ $title }}</h1>
            @if (($meta ?? null) !== null && ($meta['date'] !== null || $meta['author'] !== null))
                <p class="entry-meta">
                    @if ($meta['date'] !== null)
                        <time datetime="{{ $meta['datetime'] }}">{{ $meta['date'] }}</time>
                    @endif
                    @if ($meta['author'] !== null)
                        <span>{{ __('By') }} <a href="{{ $meta['author']['url'] }}">{{ $meta['author']['name'] }}</a></span>
                    @endif
                </p>
            @endif
        </header>

        @if (($image ?? null) !== null)
            <figure class="entry__image">
                <img src="{{ $image->url }}"@if ($image->srcset) srcset="{{ $image->srcset }}" sizes="(min-width: 70rem) 70rem, 100vw"@endif @if ($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}"@endif alt="{{ $image->alt }}" decoding="async" fetchpriority="high">
            </figure>
        @endif

        <div class="entry__content">{{ $content }}</div>

        @if (($meta ?? null) !== null && ($meta['categories'] !== [] || $meta['tags'] !== []))
            <footer class="entry__terms">
                @if ($meta['categories'] !== [])
                    <p>
                        <span class="entry__terms-label">{{ __('Categories:') }}</span>
                        @foreach ($meta['categories'] as $term)
                            <a href="{{ $term['url'] }}">{{ $term['name'] }}</a>@if (! $loop->last)<span aria-hidden="true">، </span>@endif
                        @endforeach
                    </p>
                @endif
                @if ($meta['tags'] !== [])
                    <ul class="tag-list" aria-label="{{ __('Tags') }}">
                        @foreach ($meta['tags'] as $term)
                            <li><a href="{{ $term['url'] }}">#{{ $term['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </footer>
        @endif
    </article>
@endsection
