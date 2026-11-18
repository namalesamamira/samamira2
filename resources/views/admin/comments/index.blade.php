@extends('layouts.admin')
@section('title', 'Comment moderation')
@section('content')
    <h1 class="text-xl font-semibold mb-4">Comment moderation</h1>
    <nav class="flex gap-4 mb-4" aria-label="Comment status">
        @foreach (['pending', 'approved', 'rejected'] as $filter)
            <a href="{{ route('admin.comments.index', ['status' => $filter]) }}" @if ($status === $filter) aria-current="page" @endif>{{ ucfirst($filter) }}</a>
        @endforeach
    </nav>
    @forelse ($comments as $comment)
        <article class="border rounded p-4 mb-4">
            <h2 class="font-semibold">{{ $comment->post->title }}</h2>
            <p>{{ $comment->author_name }} ({{ $comment->author_email }})</p>
            <p class="whitespace-pre-wrap my-3">{{ $comment->body }}</p>
            <form method="POST" action="{{ route('admin.comments.update', $comment) }}">
                @csrf @method('PUT')
                <button class="border rounded px-3 py-1" name="action" value="approve">Approve</button>
                <button class="border rounded px-3 py-1" name="action" value="reject">Reject</button>
            </form>
        </article>
    @empty
        <p>No {{ $status }} comments.</p>
    @endforelse
    {{ $comments->links() }}
@endsection
