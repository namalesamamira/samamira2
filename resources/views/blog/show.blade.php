@extends('layouts.blog')

@section('title', $post->title)
@php($seoPost = $post)

@section('content')
    <article>
        <x-post-image :post="$post" size="large" />
        <h1 class="text-2xl font-bold">{{ $post->title }}</h1>

        <div class="text-sm text-gray-500 mt-1">
            @if ($post->author) <a href="{{ route('blog.author', $post->author->slug) }}">{{ $post->author->name }}</a> &middot; @endif
            {{ $post->published_at?->format('M j, Y') }}
            @if ($post->category)
                &middot; <a href="{{ route('blog.category', $post->category->slug) }}" class="hover:underline">{{ $post->category->name }}</a>
            @endif
        </div>

        @if ($post->tags->isNotEmpty())
            <div class="mt-2 text-sm text-gray-500">
                @foreach ($post->tags as $tag)
                    <a href="{{ route('blog.tag', $tag->slug) }}" class="inline-block bg-gray-100 rounded px-2 py-0.5 mr-1">{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="prose mt-6">{!! $post->renderedBody() !!}</div>
    </article>

    @if ($related->isNotEmpty())
        <section class="mt-10" aria-label="Related posts">
            <h2 class="text-lg font-semibold mb-3">Related posts</h2>
            @foreach ($related as $relatedPost)
                <a class="block mb-2" href="{{ route('blog.show', $relatedPost->slug) }}">{{ $relatedPost->title }}</a>
            @endforeach
        </section>
    @endif

    <section class="mt-10" id="comments">
        <h2 class="text-lg font-semibold mb-3">Comments</h2>

        @if (session('status'))<p role="status" class="mb-4">{{ session('status') }}</p>@endif
        @forelse ($comments as $comment)
            <div class="mb-4">
                <p class="font-medium">{{ $comment->author_name }}</p>
                <p class="text-gray-700">{{ $comment->body }}</p>
            </div>
        @empty
            <p class="text-gray-500">No comments yet.</p>
        @endforelse
        {{ $comments->links() }}
        <h3 class="font-semibold mt-6 mb-3">Leave a comment</h3>
        <p class="text-sm mb-3">Comments are reviewed before appearing. Your email is never published.</p>
        <form method="POST" action="{{ route('blog.comments.store', $post->slug) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="comment_token" value="{{ \Illuminate\Support\Facades\Crypt::encryptString(json_encode(['post' => $post->id, 'time' => now()->timestamp], JSON_THROW_ON_ERROR)) }}">
            <div class="hidden" aria-hidden="true">
                <label for="comment-website">Leave this blank</label><input id="comment-website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <label for="comment-name" class="block">Name</label>
            <input id="comment-name" name="author_name" required maxlength="100" value="{{ old('author_name') }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('author_name')" />
            <label for="comment-email" class="block">Email</label>
            <input id="comment-email" name="author_email" type="email" required maxlength="255" value="{{ old('author_email') }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('author_email')" />
            <label for="comment-body" class="block">Comment</label>
            <textarea id="comment-body" name="body" required maxlength="3000" rows="4" class="border rounded w-full px-3 py-2">{{ old('body') }}</textarea>
            @foreach ($errors->all() as $message)<p role="alert" class="text-red-600">{{ $message }}</p>@endforeach
            <button type="submit" class="border rounded px-3 py-2">Submit comment</button>
        </form>
    </section>
@endsection
