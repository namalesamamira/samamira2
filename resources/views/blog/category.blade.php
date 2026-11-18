@extends('layouts.blog')

@section('title', $category->name)

@section('content')
    <nav class="text-sm text-gray-500 mb-4">
        @foreach ($breadcrumbs as $crumb)
            @if (!$loop->last)
                <a href="{{ route('blog.category', $crumb->slug) }}" class="hover:underline">{{ $crumb->name }}</a> /
            @else
                <span>{{ $crumb->name }}</span>
            @endif
        @endforeach
    </nav>

    <h1 class="text-2xl font-bold mb-6">{{ $category->name }}</h1>
    <x-blog-search />

    @forelse ($posts as $post)
        <article class="mb-8">
            <x-post-image :post="$post" />
            <h2 class="text-xl font-semibold">
                <a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">{{ $post->title }}</a>
            </h2>
            @if ($post->excerpt)
                <p class="mt-2 text-gray-700">{{ $post->excerpt }}</p>
            @endif
        </article>
    @empty
        <p>No posts in this category.</p>
    @endforelse

    {{ $posts->links() }}
@endsection
