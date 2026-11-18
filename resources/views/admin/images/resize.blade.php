@extends('layouts.admin')

@section('title', 'Resize blog images')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Resize blog images</h1>
    <p class="mb-4">Rebuild every JPG, PNG and GIF in img/full using the current BLOG_IMAGE_SIZES settings. Originals are never changed. Existing resized files are replaced individually, without deleting unrelated files or folders.</p>
    <ul class="mb-4">
        @foreach ($sizes as $name => [$width, $height])
            <li>{{ $name }}: {{ $width }} x {{ $height }}</li>
        @endforeach
    </ul>
    <div data-image-rebuild
         data-status-url="{{ route('admin.images.resize.status') }}"
         data-start-url="{{ route('admin.images.resize.start') }}"
         data-step-url="{{ route('admin.images.resize.step', ['job' => '00000000-0000-0000-0000-000000000000']) }}">
        <button type="button" class="bg-gray-900 text-white px-3 py-2 rounded" data-resize-start>Start / resume resizing</button>
        <progress value="0" max="1" class="block w-full max-w-xl my-4" aria-label="Image resize progress"></progress>
        <p role="status" data-resize-status>Loading previous progress...</p>
        <p role="alert" data-resize-error class="text-red-600 mt-2"></p>
        <ul data-resize-errors class="text-red-600 mt-2"></ul>
    </div>
@endsection
