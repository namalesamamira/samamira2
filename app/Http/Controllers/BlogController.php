<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\BlogSearch;
use Illuminate\Http\Request;

// Thin: public reads only, so this talks to models/scopes directly — no write logic to push into a service.
class BlogController extends Controller
{
    public function index(Request $request, BlogSearch $search)
    {
        $posts = $search->results($request);

        return view('blog.index', compact('posts'));
    }

    public function show(Post $post)
    {
        abort_unless(Post::published()->whereKey($post->getKey())->exists(), 404);
        $post->load('category', 'author', 'tags', 'mainMedia');
        $related = Post::published()->whereKeyNot($post->id)
            ->where(function ($query) use ($post) {
                $query->whereHas('tags', fn ($query) => $query->whereIn('tags.id', $post->tags->modelKeys()));
                if ($post->category_id !== null) {
                    $query->orWhere('category_id', $post->category_id);
                }
            })->with('category')->latest('published_at')->orderByDesc('id')->limit(3)->get();

        return view('blog.show', [
            'post' => $post,
            'comments' => $post->comments()->approved()->latest()->paginate(20)->fragment('comments'),
            'related' => $related,
        ]);
    }

    public function category(Request $request, Category $category, BlogSearch $search)
    {
        // Descendant ids computed once in memory (see Category::descendantIds) to avoid N+1 queries.
        $ids = $category->descendantIds();

        $posts = $search->results($request, Post::published()->whereIn('category_id', $ids));

        return view('blog.category', [
            'category' => $category,
            'posts' => $posts,
            'breadcrumbs' => $this->ancestors($category),
        ]);
    }

    public function tag(Request $request, Tag $tag, BlogSearch $search)
    {
        return view('blog.archive', [
            'heading' => 'Tag: '.$tag->name,
            'description' => '',
            'posts' => $search->results($request, Post::published()->whereHas('tags', fn ($query) => $query->whereKey($tag->id))),
        ]);
    }

    public function author(Request $request, Author $author, BlogSearch $search)
    {
        return view('blog.archive', [
            'heading' => 'Author: '.$author->name,
            'description' => $author->bio,
            'posts' => $search->results($request, Post::published()->where('author_id', $author->id)),
        ]);
    }

    private function ancestors(Category $category): array
    {
        $chain = [$category];
        $current = $category;

        while ($current->parent !== null) {
            $current = $current->parent;
            array_unshift($chain, $current);
        }

        return $chain;
    }
}
