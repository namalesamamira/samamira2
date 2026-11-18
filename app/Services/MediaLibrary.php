<?php

namespace App\Services;

use App\Models\MediaImage;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MediaLibrary
{
    public function importOriginals(): void
    {
        foreach (app(BlogImageService::class)->originals() as $filename) {
            MediaImage::firstOrCreate(['filename' => $filename], ['original_name' => $filename]);
        }
    }

    public function unusedFilenames(): array
    {
        $used = [];
        $filenames = MediaImage::pluck('filename')->all();
        foreach (Post::select('images', 'body')->cursor() as $post) {
            foreach ($post->images ?? [] as $filename) {
                $used[$filename] = true;
            }
            foreach ($filenames as $filename) {
                if (str_contains($post->body, $filename)) {
                    $used[$filename] = true;
                }
            }
        }

        return array_values(array_diff($filenames, array_keys($used)));
    }

    public function deleteUnused(MediaImage $media): void
    {
        DB::transaction(function () use ($media) {
            $media = MediaImage::whereKey($media->id)->lockForUpdate()->firstOrFail();
            if ($media->posts()->exists()) {
                throw ValidationException::withMessages(['media' => 'This image is used by a post and cannot be deleted.']);
            }
            app(BlogImageService::class)->delete($media->filename, array_keys(app(BlogImageService::class)->sizes()));
            $media->delete();
        });
    }
}
