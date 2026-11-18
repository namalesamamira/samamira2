<?php

namespace App\Services;

use App\Models\MediaImage;
use App\Models\Post;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Slug generation/uniqueness and publish-state transitions for posts — kept
 * out of the controller and the model so both admin CRUD and seeders reuse the same rules.
 */
class PostService
{
    public function save(Post $post, array $data): Post
    {
        return DB::transaction(function () use ($post, $data) {
            $content = app(BlogContent::class);
            $data['body_format'] ??= $post->body_format;
            if ($data['body_format'] === 'html') {
                $data['body'] = $content->render($data['body'] ?? '', 'html');
                if (mb_strlen($data['body']) > 200000) {
                    throw ValidationException::withMessages(['body' => 'The body must not exceed 200,000 characters.']);
                }
                if (trim(strip_tags($data['body'])) === '' && ! str_contains($data['body'], '<img')) {
                    throw ValidationException::withMessages(['body' => 'Enter a body with text or an image.']);
                }
            }
            $inline = $content->inlineImages($data['body'] ?? '', $data['body_format']);
            $previousInline = $content->inlineImages($post->body ?? '', $post->body_format);
            $filenames = array_unique([...($data['images'] ?? []), ...$inline]);
            $existing = [...($post->images ?? []), ...$previousInline];
            $media = MediaImage::whereIn('filename', $filenames)->orderBy('id')->lockForUpdate()->pluck('filename')->all();
            if (array_diff($filenames, $media, $existing)) {
                throw ValidationException::withMessages(['images' => 'A selected image was removed. Select it again from the media library.']);
            }
            if (! $post->exists) {
                $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title']);
            }
            $post->fill(Arr::except($data, 'tags'))->save();
            $post->tags()->sync($data['tags'] ?? []);

            return $post;
        });
    }

    public function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;

        while ($this->slugTaken($slug, $ignoreId)) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function slugTaken(string $slug, ?int $ignoreId): bool
    {
        return Post::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }
}
