@extends('layouts.admin')

@section('title', 'Posts')

@section('content')
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-xl font-semibold">Posts</h1>
        <a href="{{ route('admin.posts.create') }}" class="bg-gray-900 text-white px-3 py-2 rounded">New post</a>
    </div>

    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="border-b">
                <th class="py-2">Title</th>
                <th class="py-2">Category</th>
                <th class="py-2">Status</th>
                <th class="py-2"></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($posts as $post)
                <tr class="border-b">
                    <td class="py-2"><x-post-image :post="$post" />{{ $post->title }}</td>
                    <td class="py-2">{{ $post->category?->name }}</td>
                    <td class="py-2">{{ $post->status }}</td>
                    <td class="py-2 text-right space-x-2">
                        <a href="{{ route('admin.posts.edit', $post) }}" class="hover:underline">Edit</a>
                        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $posts->links() }}
@endsection
