<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Owns the menu tree: saving a reordered/reparented tree from the admin editor,
 * resolving each item's URL, and caching the rendered tree for the public <x-nav> component.
 */
class MenuTreeService
{
    public function maxDepth(): int
    {
        return config('blog.max_menu_depth', 3);
    }

    /**
     * Persist a full tree posted by the admin drag-and-drop editor.
     *
     * @param  array<int, array{id: int, children: array}>  $nodes
     */
    public function save(Menu $menu, array $nodes): void
    {
        $existingIds = $menu->items()->pluck('id')->all();

        DB::transaction(function () use ($menu, $nodes, $existingIds) {
            $this->saveLevel($menu, $nodes, null, 0, $existingIds);
        });
    }

    /**
     * @param  array<int, array{id: int, children: array}>  $nodes
     * @param  list<int>  $validIds  ids allowed to belong to this menu, checked up front so a
     *                                crafted payload can't move another menu's items into this tree
     */
    private function saveLevel(Menu $menu, array $nodes, ?int $parentId, int $depth, array $validIds): void
    {
        if ($depth >= $this->maxDepth()) {
            throw new InvalidArgumentException('Menu tree exceeds the configured max depth.');
        }

        foreach ($nodes as $sortOrder => $node) {
            if (! in_array($node['id'], $validIds, true)) {
                throw new InvalidArgumentException("Item {$node['id']} does not belong to this menu.");
            }

            MenuItem::where('id', $node['id'])->update([
                'parent_id' => $parentId,
                'sort_order' => $sortOrder,
            ]);

            if (! empty($node['children'])) {
                $this->saveLevel($menu, $node['children'], $node['id'], $depth + 1, $validIds);
            }
        }
    }

    /**
     * Resolved, cached tree for a given menu handle, consumed by the <x-nav> component.
     *
     * @return array<int, array{item: MenuItem, url: string, children: array}>
     */
    public function tree(string $handle): array
    {
        return Cache::rememberForever("menu-tree:{$handle}", function () use ($handle) {
            $menu = Menu::where('handle', $handle)->first();

            if ($menu === null) {
                return [];
            }

            $items = $menu->items()->get();

            return $this->resolve(TreeBuilder::build($items));
        });
    }

    private function resolve($nodes): array
    {
        return $nodes->map(fn ($node) => [
            'item' => $node['item'],
            'url' => $this->resolveUrl($node['item']),
            'children' => $this->resolve($node['children']),
        ])->all();
    }

    /**
     * Linked items (post/category) resolve their URL here, at render time, so a
     * slug change elsewhere doesn't leave a stale URL baked into the menu row.
     */
    private function resolveUrl(MenuItem $item): string
    {
        return match ($item->type) {
            'post' => optional(Post::find($item->linked_id))->slug
                ? route('blog.show', Post::find($item->linked_id)->slug)
                : '#',
            'category' => optional(Category::find($item->linked_id))->slug
                ? route('blog.category', Category::find($item->linked_id)->slug)
                : '#',
            'page_blog_index' => route('blog.index'),
            default => $item->url ?? '#',
        };
    }

    public function bustCache(string $handle): void
    {
        Cache::forget("menu-tree:{$handle}");
    }

    public function bustAllCaches(): void
    {
        foreach (Menu::pluck('handle') as $handle) {
            $this->bustCache($handle);
        }
    }
}
