<?php

namespace App\Models;

use App\Services\BlogContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'category_id', 'author_id',
        'status', 'published_at', 'seo_title', 'seo_description', 'images', 'body_format',
    ];

    protected $attributes = ['images' => '[]', 'body_format' => 'markdown'];

    protected $casts = [
        'published_at' => 'datetime',
        'images' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function legacyImages(): HasMany
    {
        return $this->hasMany(PostImage::class)->orderBy('sort_order');
    }

    public function imageUrl(string $filename, string $size = 'thumb'): string
    {
        if (str_contains($filename, '/')) {
            return str_starts_with($filename, '/') ? asset(ltrim($filename, '/')) : $filename;
        }

        return asset("img/{$size}/{$filename}");
    }

    public function mainImageUrl(string $size = 'thumb'): ?string
    {
        $filename = $this->images[0] ?? null;

        return $filename === null ? null : $this->imageUrl($filename, $size);
    }

    /** @return HasOne<MediaImage, $this> */
    public function mainMedia(): HasOne
    {
        return $this->hasOne(MediaImage::class, 'filename', 'main_image_filename');
    }

    public function getMainImageFilenameAttribute(): ?string
    {
        return $this->images[0] ?? null;
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function renderedBody(): string
    {
        return app(BlogContent::class)->render($this->body, $this->body_format);
    }
}
