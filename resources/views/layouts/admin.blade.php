<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Admin')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900">
        <div class="flex flex-col md:flex-row min-h-screen">
            <aside class="w-full md:w-48 md:shrink-0 border-b md:border-b-0 md:border-r p-4 space-y-2">
                <a href="{{ route('admin.posts.index') }}" class="block hover:underline">Posts</a>
                <a href="{{ route('blogs.table') }}" class="block hover:underline">Posts table</a>
                <a href="{{ route('admin.categories.index') }}" class="block hover:underline">Categories</a>
                <a href="{{ route('admin.menus.index') }}" class="block hover:underline">Menus</a>
                <a href="{{ route('admin.comments.index') }}" class="block hover:underline">Comments</a>
                <a href="{{ route('admin.media.index') }}" class="block hover:underline">Media library</a>
                @role('admin')
                    <a href="{{ route('admin.images.resize.index') }}" class="block hover:underline">Resize images</a>
                @endrole
            </aside>

            <main class="flex-1 min-w-0 p-4 md:p-6">
                @if (session('status'))
                    <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
                @endif

                @yield('content')
            </main>
        </div>
    </body>
</html>
