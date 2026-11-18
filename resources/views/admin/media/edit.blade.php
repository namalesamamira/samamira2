@extends('layouts.admin')
@section('title', 'Edit image')
@section('content')
    <h1 class="text-xl font-semibold mb-4">Edit image</h1>
    <img src="{{ $media->url('full') }}" alt="{{ $media->alt }}" class="max-w-full mb-4" style="max-height:400px">
    <p>{{ $media->original_name }}</p>
    <form method="POST" action="{{ route('admin.media.update', $media) }}" class="space-y-3 max-w-xl">
        @csrf @method('PUT')
        @foreach ($errors->all() as $message)<p role="alert" class="text-red-600">{{ $message }}</p>@endforeach
        <label for="media-alt" class="block">Alternative text</label>
        <input id="media-alt" name="alt" value="{{ old('alt', $media->alt) }}" maxlength="255" class="border rounded p-2 w-full">
        <label for="media-caption" class="block">Caption</label>
        <textarea id="media-caption" name="caption" maxlength="1000" class="border rounded p-2 w-full">{{ old('caption', $media->caption) }}</textarea>
        <p>Crop focal point: 0 = left/top, 50 = center, 100 = right/bottom. Changing it rebuilds every configured size for all posts using this image.</p>
        <label for="focal-x" class="block">Horizontal focal point (%)</label>
        <input id="focal-x" name="focal_x" type="number" min="0" max="100" required value="{{ old('focal_x', $media->focal_x) }}" class="border p-2">
        <label for="focal-y" class="block">Vertical focal point (%)</label>
        <input id="focal-y" name="focal_y" type="number" min="0" max="100" required value="{{ old('focal_y', $media->focal_y) }}" class="border p-2">
        <button class="border rounded p-2" type="submit">Save image metadata</button>
    </form>
    <h2 class="font-semibold mt-6">Used by posts</h2>
    @forelse ($posts as $post)
        <a class="block underline" href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a>
    @empty
        <p>This image is not referenced by any saved post. Unsaved editor selections are not counted.</p>
        @role('admin')
            <form method="POST" action="{{ route('admin.media.destroy', $media) }}" onsubmit="return confirm('Permanently delete this unused original and its configured variants? Unsaved editors may need to choose another image.');" class="mt-4">
                @csrf @method('DELETE')
                <button class="border rounded p-2 text-red-600">Delete unused image permanently</button>
            </form>
        @endrole
    @endforelse
@endsection
