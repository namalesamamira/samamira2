<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;

class PostController extends Controller
{
    /**
     * List published posts.
     */
    public function index(): JsonResponse
    {
        $posts = Post::published()->with('category', 'author', 'tags')->latest('published_at')->paginate(20);

        return PostResource::collection($posts)->response()->setStatusCode(200);
    }

    /**
     * Show a single published post by slug.
     */
    public function show(string $slug): JsonResponse
    {
        $post = Post::published()->where('slug', $slug)->with('category', 'author', 'tags')->firstOrFail();

        return (new PostResource($post))->response()->setStatusCode(200);
    }
}
