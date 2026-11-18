<?php

namespace App\Http\Controllers;

use App\Services\BlogImageService;
use Illuminate\Support\Facades\Storage;

class BlogImageController extends Controller
{
    public function show(string $size, string $filename, BlogImageService $images)
    {
        abort_unless($size === 'full' || array_key_exists($size, $images->sizes()), 404);
        abort_unless($images->validFilename($filename), 404);
        $disk = Storage::disk('blog-images');
        $path = "{$size}/{$filename}";
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ])->setAutoEtag();
    }
}
