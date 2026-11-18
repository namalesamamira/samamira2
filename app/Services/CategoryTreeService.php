<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

/**
 * Owns every rule about how categories relate to each other: cycle checks,
 * depth limits, reparenting on delete. Controllers and FormRequests call into
 * this instead of embedding tree logic, so the rules live in one tested place.
 */
class CategoryTreeService
{
    public function maxDepth(): int
    {
        return config('blog.max_category_depth', 3);
    }

    /**
     * True if setting $category's parent to $parentId would make $category
     * its own ancestor (a cycle) — walks up from the proposed parent looking for $category.
     */
    public function wouldCreateCycle(?Category $category, ?int $parentId): bool
    {
        if ($category === null || $parentId === null) {
            return false;
        }

        if ($parentId === $category->id) {
            return true;
        }

        $current = Category::find($parentId);

        while ($current !== null) {
            if ($current->id === $category->id) {
                return true;
            }

            $current = $current->parent;
        }

        return false;
    }

    /**
     * Depth the category would sit at (0-indexed) if given this parent.
     */
    public function depthFor(?int $parentId): int
    {
        $depth = 0;
        $current = $parentId !== null ? Category::find($parentId) : null;

        while ($current !== null) {
            $depth++;
            $current = $current->parent;
        }

        return $depth;
    }

    public function exceedsMaxDepth(?int $parentId): bool
    {
        return $this->depthFor($parentId) >= $this->maxDepth();
    }

    /**
     * Deleting a category must not orphan its children or posts, so this
     * reparents children to the deleted category's parent, nulls out its
     * posts' category_id, then deletes — all in one transaction to avoid a half-applied tree.
     */
    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category->children()->update(['parent_id' => $category->parent_id]);
            $category->posts()->update(['category_id' => null]);
            $category->delete();
        });
    }
}
