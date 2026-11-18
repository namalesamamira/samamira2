<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use Illuminate\Http\JsonResponse;

class AuthorController extends Controller
{
    /**
     * List all authors.
     */
    public function index(): JsonResponse
    {
        return AuthorResource::collection(Author::orderBy('name')->get())->response()->setStatusCode(200);
    }
}
