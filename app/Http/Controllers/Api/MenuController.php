<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MenuTreeService;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function __construct(private MenuTreeService $menuTree) {}

    /**
     * Resolved, cached tree for a menu handle (e.g. "main", "footer").
     */
    public function show(string $handle): JsonResponse
    {
        return response()->json(['data' => $this->menuTree->tree($handle)], 200);
    }
}
