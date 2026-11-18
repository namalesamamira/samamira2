<?php

use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BlogFeedController;
use App\Http\Controllers\BlogImageController;
use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

// Picked up automatically: App\Support\RouteFiles::discover() loads every routes/*.php
// file as a web route group, so a new file here needs no registration elsewhere.
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{category:slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{tag:slug}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/author/{author:slug}', [BlogController::class, 'author'])->name('blog.author');
Route::get('/blog/feed.xml', [BlogFeedController::class, 'feed'])->name('blog.feed');
Route::get('/sitemap.xml', [BlogFeedController::class, 'sitemap'])->name('blog.sitemap');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::post('/blog/{post:slug}/comments', [CommentController::class, 'store'])->middleware('throttle:5,1')->name('blog.comments.store');
Route::get('/img/{size}/{filename}', [BlogImageController::class, 'show'])
    ->where('size', '[a-z][a-z0-9_-]*')
    ->where('filename', '[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?i:jpe?g|png|gif)')
    ->name('blog.image');

Route::middleware(['auth', 'role:admin|editor'])->group(function () {
    Route::get('/blogs/table', [PostController::class, 'index'])->name('blogs.table');
    Route::delete('/blogs/table/{post}', [PostController::class, 'destroy'])
        ->middleware('permission:posts.delete')
        ->name('blogs.table.destroy');
});
