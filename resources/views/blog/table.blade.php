<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Posts - {{ config('app.name') }}</title>
        @vite('resources/css/blog-table.css')
    </head>
    <body>
        <div class="page">
            <header class="navbar navbar-expand-md">
                <nav class="container-xl" aria-label="Blog management">
                    <a class="navbar-brand" href="{{ route('blog.index') }}">Blog</a>
                    <a class="nav-link" href="{{ route('admin.posts.index') }}">Admin posts</a>
                </nav>
            </header>
            <main class="page-wrapper">
                <div class="page-header">
                    <div class="container-xl d-flex justify-content-between align-items-center">
                        <h1 class="page-title">Posts</h1>
                        <a class="btn btn-primary" href="{{ route('admin.posts.create') }}">New post</a>
                    </div>
                </div>
                <div class="page-body">
                    <div class="container-xl">
                        @if (session('status'))
                            <div class="alert alert-success" role="status">{{ session('status') }}</div>
                        @endif
                        <div class="card">
                            <div class="table-responsive">
                                <table class="table table-vcenter card-table" aria-label="Blog posts">
                                    <thead>
                                        <tr>
                                            <th scope="col">Title</th>
                                            <th scope="col">Category</th>
                                            <th scope="col">Author</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Published at</th>
                                            <th scope="col" class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($posts as $post)
                                            <tr>
                                                <td><x-post-image :post="$post" />{{ $post->title }}</td>
                                                <td>{{ $post->category?->name ?? 'Uncategorized' }}</td>
                                                <td>{{ $post->author?->name ?? 'No author' }}</td>
                                                <td>{{ ucfirst($post->status) }}</td>
                                                <td>{{ $post->published_at?->format('M j, Y H:i') ?? 'Not scheduled' }}</td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-sm" href="{{ route('admin.posts.edit', $post) }}" aria-label="Edit {{ $post->title }}">Edit</a>
                                                    @can('posts.delete')
                                                        <form method="POST" action="{{ route('blogs.table.destroy', $post) }}" class="d-inline" onsubmit="return confirm('Delete this post? This cannot be undone.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $post->title }}">Delete</button>
                                                        </form>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="text-center text-secondary py-4">No posts yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if ($posts->hasPages())
                                <div class="card-footer">
                                    {{ $posts->links('pagination::bootstrap-5') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
