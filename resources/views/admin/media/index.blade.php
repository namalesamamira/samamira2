@extends('layouts.admin')
@section('title', 'Media library')
@section('content')
    <h1 class="text-xl font-semibold mb-4">Media library</h1>
    <p class="mb-4">Images are shared between editors and can be reused in post images or Markdown. Cleanup is explicit and admin-only; images referenced by a post cannot be deleted.</p>
    <form method="GET" class="mb-4">
        <label for="media-query">Search images</label>
        <input id="media-query" name="q" value="{{ request('q') }}" class="border rounded p-2">
        <label><input type="checkbox" name="unused" value="1" @checked(request()->boolean('unused'))> Unused only</label>
        <button class="border rounded p-2">Filter</button>
    </form>
    @foreach ($errors->all() as $message)<p role="alert" class="text-red-600">{{ $message }}</p>@endforeach
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @forelse ($media as $image)
            <article class="border rounded p-3">
                <img src="{{ $image->url() }}" alt="{{ $image->alt ?? $image->original_name }}" width="120" height="120">
                <p class="break-all">{{ $image->original_name }}</p>
                <a class="underline" href="{{ route('admin.media.edit', $image) }}">Edit metadata and crop</a>
            </article>
        @empty
            <p>No images found.</p>
        @endforelse
    </div>
    {{ $media->links() }}
@endsection
