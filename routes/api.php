<?php

use App\Http\Controllers\Api\AuthorController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\TagController;
use Illuminate\Support\Facades\Route;

// api.php is routed through the "api" group by RouteFiles::discover(), not "web".
Route::middleware('throttle:api')->group(function (): void {
    Route::get('/posts', [PostController::class, 'index']);
    Route::get('/posts/{slug}', [PostController::class, 'show']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}', [CategoryController::class, 'show']);

    Route::get('/tags', [TagController::class, 'index']);
    Route::get('/authors', [AuthorController::class, 'index']);
    Route::get('/menus/{handle}', [MenuController::class, 'show']);
});
