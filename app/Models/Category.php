<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'parent_id', 'sort_order'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id')->orderBy('sort_order');
    }

    /**
     * Ids of this category plus all of its descendants.
     *
     * Recurses over an already-loaded collection (not a query per level) so a
     * category page can filter posts by [self + descendants] in one query.
     */
    public function descendantIds(?Collection $all = null): array
    {
        $all ??= Category::all();

        $ids = [$this->id];

        foreach ($all->where('parent_id', $this->id) as $child) {
            $ids = array_merge($ids, $child->descendantIds($all));
        }

        return $ids;
    }
}
