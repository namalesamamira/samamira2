<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;

class TagController extends Controller
{
    /**
     * List all tags.
     */
    public function index(): JsonResponse
    {
        return TagResource::collection(Tag::orderBy('name')->get())->response()->setStatusCode(200);
    }
}
