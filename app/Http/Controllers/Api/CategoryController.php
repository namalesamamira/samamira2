<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * List all categories.
     */
    public function index(): JsonResponse
    {
        $categories = Category::orderBy('parent_id')->orderBy('sort_order')->get();

        return CategoryResource::collection($categories)->response()->setStatusCode(200);
    }

    /**
     * Show a single category by slug.
     */
    public function show(string $slug): JsonResponse
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        return (new CategoryResource($category))->response()->setStatusCode(200);
    }
}
