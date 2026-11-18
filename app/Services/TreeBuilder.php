<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Builds a parent/children tree in memory from a flat collection of rows.
 * Works for any model with `id` and `parent_id` — shared by categories and menu items
 * so both admin trees and public nav rendering avoid N+1 queries (one query, then recurse in PHP).
 */
class TreeBuilder
{
    /**
     * @return Collection<int, array{item: mixed, children: Collection}>
     */
    public static function build(Collection $items, ?int $parentId = null): Collection
    {
        return $items
            ->where('parent_id', $parentId)
            ->sortBy('sort_order')
            ->values()
            ->map(fn ($item) => [
                'item' => $item,
                'children' => self::build($items, $item->id),
            ]);
    }
}
