<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaImage extends Model
{
    protected $fillable = ['filename', 'original_name', 'alt', 'caption', 'focal_x', 'focal_y'];

    protected $casts = ['focal_x' => 'integer', 'focal_y' => 'integer'];

    public function url(string $size = 'thumb'): string
    {
        return asset("img/{$size}/{$this->filename}");
    }

    public function posts()
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $this->filename).'%';

        return Post::where(fn ($query) => $query->whereJsonContains('images', $this->filename)
            ->orWhereRaw("body LIKE ? ESCAPE '!'", [$like]));
    }
}
