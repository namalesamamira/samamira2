<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BlogImageRebuild;
use App\Services\BlogImageService;
use Illuminate\Support\Arr;

class ImageResizeController extends Controller
{
    public function index(BlogImageService $images)
    {
        return view('admin.images.resize', ['sizes' => $images->sizes()]);
    }

    public function status(BlogImageRebuild $rebuild)
    {
        return $this->progress($rebuild->status());
    }

    public function start(BlogImageRebuild $rebuild)
    {
        return $this->progress($rebuild->start());
    }

    public function step(string $job, BlogImageRebuild $rebuild)
    {
        return $this->progress($rebuild->step($job));
    }

    private function progress(?array $state)
    {
        return response()->json(['job' => $state === null ? null : Arr::except($state, ['files', 'sizes'])]);
    }
}
