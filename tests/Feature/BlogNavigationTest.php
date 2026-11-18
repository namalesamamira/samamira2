<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Services\MenuTreeService;
use Illuminate\Support\Facades\Cache;
use Tests\BlogTestCase;

class BlogNavigationTest extends BlogTestCase
{
    public function test_menu_resolves_each_supported_link_type_and_missing_targets(): void
    {
        $post = Post::factory()->published()->create();
        $category = Category::factory()->create();
        $menu = Menu::factory()->create(['handle' => 'main']);
        foreach ([
            ['label' => 'Post', 'type' => 'post', 'linked_id' => $post->id],
            ['label' => 'Category', 'type' => 'category', 'linked_id' => $category->id],
            ['label' => 'Blog', 'type' => 'page_blog_index'],
            ['label' => 'External', 'type' => 'url', 'url' => 'https://example.test', 'open_in_new_tab' => true],
            ['label' => 'Missing', 'type' => 'post', 'linked_id' => 999],
        ] as $order => $data) {
            $menu->items()->create($data + ['sort_order' => $order]);
        }
        $tree = app(MenuTreeService::class)->tree('main');
        $this->assertSame([
            route('blog.show', $post->slug), route('blog.category', $category->slug),
            route('blog.index'), 'https://example.test', '#',
        ], array_column($tree, 'url'));
        $this->get(route('blog.index'))->assertOk()->assertSee('External')->assertSee('rel="noopener"', false);
    }

    public function test_item_changes_and_deletions_invalidate_cached_navigation(): void
    {
        $menu = Menu::factory()->create();
        $item = $menu->items()->create(['label' => 'Original', 'type' => 'url', 'url' => '/original']);
        $service = app(MenuTreeService::class);
        $this->assertSame('/original', $service->tree($menu->handle)[0]['url']);
        $this->assertTrue(Cache::has("menu-tree:{$menu->handle}"));
        $item->update(['url' => '/updated']);
        $this->assertSame('/updated', $service->tree($menu->handle)[0]['url']);
        $item->delete();
        $this->assertSame([], $service->tree($menu->handle));
    }

    public function test_post_and_category_slug_changes_invalidate_linked_urls(): void
    {
        $menu = Menu::factory()->create();
        $post = Post::factory()->create();
        $category = Category::factory()->create();
        $menu->items()->create(['label' => 'Post', 'type' => 'post', 'linked_id' => $post->id, 'sort_order' => 0]);
        $menu->items()->create(['label' => 'Category', 'type' => 'category', 'linked_id' => $category->id, 'sort_order' => 1]);
        $service = app(MenuTreeService::class);
        $service->tree($menu->handle);
        $post->update(['slug' => 'changed-post']);
        $category->update(['slug' => 'changed-category']);
        $tree = $service->tree($menu->handle);
        $this->assertSame(route('blog.show', 'changed-post'), $tree[0]['url']);
        $this->assertSame(route('blog.category', 'changed-category'), $tree[1]['url']);
    }

    public function test_failed_tree_save_rolls_back_earlier_updates(): void
    {
        $menu = Menu::factory()->create();
        $item = $menu->items()->create(['label' => 'Item', 'type' => 'url', 'sort_order' => 5]);
        try {
            app(MenuTreeService::class)->save($menu, [
                ['id' => $item->id, 'children' => []],
                ['id' => 999, 'children' => []],
            ]);
            $this->fail('A foreign item must be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('does not belong', $exception->getMessage());
        }
        $this->assertSame(5, $item->fresh()->sort_order);
    }
}
