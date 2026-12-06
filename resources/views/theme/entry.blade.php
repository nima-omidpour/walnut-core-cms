{{-- One entry of any content type: the public page (task 1.15) and the signed preview (task 1.8).
     $content is sanitised renderer output (an HtmlString), so {{ }} prints it as HTML.
     Public pages also get $breadcrumbs, $image (MediaImage|null), $isFrontPage, $type (the
     ContentType), $fields (EntryFieldValue list: the filled custom fields, task 3.2), $terms (a
     custom type's terms by taxonomy) and, for posts and dated types, $meta (date, datetime,
     author, categories, tags); the preview gets $preview and $autosaved. A theme can give a
     content type its own view: entry-<type>.blade.php. --}}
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
                        @if ($meta['author']['url'] !== null)
                            <span>{{ __('By') }} <a href="{{ $meta['author']['url'] }}">{{ $meta['author']['name'] }}</a></span>
                        @else
                            <span>{{ __('By') }} {{ $meta['author']['name'] }}</span>
                        @endif
                    @endif
                </p>
            @endif
        </header>

        @if (($image ?? null) !== null)
            <figure class="entry__image">
                <img src="{{ $image->url }}"@if ($image->srcset) srcset="{{ $image->srcset }}" sizes="(min-width: 70rem) 70rem, 100vw"@endif @if ($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}"@endif alt="{{ $image->alt }}" decoding="async" fetchpriority="high">
            </figure>
        @endif

        @if (($fields ?? []) !== [])
            <dl class="entry__fields">
                @foreach ($fields as $field)
                    <dt>{{ $field->label }}</dt>
                    <dd>
                        @if ($field->image !== null)
                            <img src="{{ $field->image->url }}"@if ($field->image->width && $field->image->height) width="{{ $field->image->width }}" height="{{ $field->image->height }}"@endif alt="{{ $field->image->alt }}" loading="lazy" decoding="async">
                        @elseif ($field->url !== null)
                            <a href="{{ $field->url }}" rel="noopener nofollow">{{ $field->text }}</a>
                        @else
                            {{ $field->text }}
                        @endif
                    </dd>
                @endforeach
            </dl>
        @endif

        <div class="entry__content">{{ $content }}</div>

        @if (($terms ?? []) !== [])
            <footer class="entry__terms">
                @foreach ($terms as $group)
                    <p>
                        <span class="entry__terms-label">{{ $group['taxonomy'] }}:</span>
                        @foreach ($group['names'] as $name)
                            {{ $name }}@if (! $loop->last)<span aria-hidden="true">، </span>@endif
                        @endforeach
                    </p>
                @endforeach
            </footer>
        @endif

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
