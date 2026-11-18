@extends('layouts.blog')

@section('title', $heading)

@section('content')
    <h1 class="text-2xl font-bold mb-4">{{ $heading }}</h1>
    @if ($description)<p class="mb-4">{{ $description }}</p>@endif
    <x-blog-search />
    @forelse ($posts as $post)
        <article class="mb-8">
            <x-post-image :post="$post" />
            <h2 class="text-xl font-semibold"><a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a></h2>
            <p>{{ $post->excerpt }}</p>
        </article>
    @empty
        <p>No posts found.</p>
    @endforelse
    {{ $posts->links() }}
@endsection
