@props(['post' => null, 'title' => null])
@php
    $seoTitle = $post?->seo_title ?: ($post?->title ?: ($title ?: config('app.name')));
    $description = $post?->seo_description ?: ($post?->excerpt ?: ($post ? \Illuminate\Support\Str::limit(strip_tags($post->renderedBody()), 160, '') : 'Read the latest articles on '.config('app.name').'.'));
    $canonical = $post ? route('blog.show', $post->slug) : url()->current();
    if (!$post && request()->integer('page') > 1) $canonical .= '?page='.request()->integer('page');
    $image = $post?->mainImageUrl('large');
    $schema = $post ? array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $description,
        'url' => $canonical,
        'mainEntityOfPage' => $canonical,
        'image' => $image ? [$image] : null,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at?->toIso8601String(),
        'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name, 'url' => route('blog.author', $post->author->slug)] : null,
    ]) : null;
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
@if (request()->filled('q'))<meta name="robots" content="noindex,follow">@endif
<meta property="og:type" content="{{ $post ? 'article' : 'website' }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $description }}">
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    <meta name="twitter:image" content="{{ $image }}">
@endif
@if ($post)
    <meta property="article:published_time" content="{{ $post->published_at?->toIso8601String() }}">
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
@endif
