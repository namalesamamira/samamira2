@extends('layouts.blog')

@section('title', 'Blog')

@section('content')
    <h1 class="text-2xl font-bold mb-4">Blog</h1>
    <x-blog-search />

    @forelse ($posts as $post)
        <article class="mb-8">
            <x-post-image :post="$post" />
            <h2 class="text-xl font-semibold">
                <a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">{{ $post->title }}</a>
            </h2>
            @if ($post->category)
                <a href="{{ route('blog.category', $post->category->slug) }}" class="text-sm text-gray-500 hover:underline">
                    {{ $post->category->name }}
                </a>
            @endif
            @if ($post->excerpt)
                <p class="mt-2 text-gray-700">{{ $post->excerpt }}</p>
            @endif
        </article>
    @empty
        <p>No posts yet.</p>
    @endforelse

    {{ $posts->links() }}
@endsection
