<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Services\CategoryTreeService;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CategoryTreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_category_cannot_become_its_own_parent(): void
    {
        $category = Category::factory()->create();

        $service = app(CategoryTreeService::class);

        $this->assertTrue($service->wouldCreateCycle($category, $category->id));
    }

    public function test_a_category_cannot_become_a_descendants_child(): void
    {
        $grandparent = Category::factory()->create();
        $parent = Category::factory()->create(['parent_id' => $grandparent->id]);
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $service = app(CategoryTreeService::class);

        // Moving grandparent under its own grandchild would create a cycle.
        $this->assertTrue($service->wouldCreateCycle($grandparent, $child->id));
    }

    public function test_deleting_a_category_reparents_its_children_and_orphans_its_posts(): void
    {
        $grandparent = Category::factory()->create();
        $parent = Category::factory()->create(['parent_id' => $grandparent->id]);
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $post = \App\Models\Post::factory()->create(['category_id' => $parent->id]);

        app(CategoryTreeService::class)->delete($parent);

        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
        $this->assertSame($grandparent->id, $child->fresh()->parent_id);
        $this->assertNull($post->fresh()->category_id);
    }

    public function test_exceeding_max_depth_is_detected(): void
    {
        config(['blog.max_category_depth' => 2]);

        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);

        $service = app(CategoryTreeService::class);

        // root=depth0, child=depth1; nesting one more under child hits the depth-2 limit.
        $this->assertTrue($service->exceedsMaxDepth($child->id));
    }
}
