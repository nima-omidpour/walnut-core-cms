{{-- <x-seo>: App\Core\Seo\View\SeoHead. Every value is escaped by {{ }}; $jsonLd is an HtmlString
     from JsonLd::script, which escapes < > & so nothing can close the script tag. --}}
<title>{{ $title }}</title>
@if ($page !== null)
@if ($page->description !== null)
<meta name="description" content="{{ $page->description }}">
@endif
@if ($page->canonical !== null)
<link rel="canonical" href="{{ $page->canonical }}">
@endif
@foreach ($hreflang as $code => $url)
<link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
@endforeach
@if ($page->robotsContent() !== null)
<meta name="robots" content="{{ $page->robotsContent() }}">
@endif
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="{{ $locale }}">
<meta property="og:type" content="{{ $page->type }}">
<meta property="og:title" content="{{ $page->socialTitle }}">
@if ($page->description !== null)
<meta property="og:description" content="{{ $page->description }}">
@endif
@if ($page->canonical !== null)
<meta property="og:url" content="{{ $page->canonical }}">
@endif
@if ($imageUrl !== null)
<meta property="og:image" content="{{ $imageUrl }}">
@if ($page->image->width && $page->image->height)
<meta property="og:image:width" content="{{ $page->image->width }}">
<meta property="og:image:height" content="{{ $page->image->height }}">
@endif
@if ($page->image->alt !== '')
<meta property="og:image:alt" content="{{ $page->image->alt }}">
@endif
@endif
@if ($page->publishedTime !== null)
<meta property="article:published_time" content="{{ $page->publishedTime }}">
@endif
@if ($page->modifiedTime !== null)
<meta property="article:modified_time" content="{{ $page->modifiedTime }}">
@endif
<meta name="twitter:card" content="{{ $imageUrl !== null ? 'summary_large_image' : 'summary' }}">
@if ($jsonLd !== null)
{{ $jsonLd }}
@endif
@endif
