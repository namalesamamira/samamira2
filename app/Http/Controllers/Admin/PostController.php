<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use App\Models\Author;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\PostService;
use Illuminate\Http\Request;

// Thin: validate via FormRequest, delegate to PostService, return a response.
class PostController extends Controller
{
    public function __construct(private PostService $posts) {}

    public function index(Request $request)
    {
        $posts = Post::with('category', 'author', 'mainMedia')->latest()->orderByDesc('id')->paginate(20);

        return view($request->routeIs('blogs.table') ? 'blog.table' : 'admin.posts.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.posts.form', [
            'post' => new Post,
            'categories' => Category::orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function store(StorePostRequest $request)
    {
        $this->posts->save(new Post, $request->validated());

        return redirect()->route('admin.posts.index')->with('status', 'Post created.');
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', [
            'post' => $post,
            'categories' => Category::orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post)
    {
        $this->posts->save($post, $request->validated());

        return redirect()->route('admin.posts.index')->with('status', 'Post updated.');
    }

    public function destroy(Request $request, Post $post)
    {
        $post->delete();

        return redirect()->route($request->routeIs('blogs.table.destroy') ? 'blogs.table' : 'admin.posts.index')
            ->with('status', 'Post deleted.');
    }
}
