<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Tests\BlogTestCase;

class AdminCategoryTest extends BlogTestCase
{
    public function test_editor_can_create_edit_update_and_delete_a_category(): void
    {
        $this->signInAs('editor');
        $this->get(route('admin.categories.index'))->assertOk();
        $this->get(route('admin.categories.create'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'News', 'slug' => 'news'])
            ->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();
        $category = Category::where('slug', 'news')->firstOrFail();
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('News');
        $this->put(route('admin.categories.update', $category), ['name' => 'Updated news', 'slug' => 'news'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Updated news', $category->fresh()->name);
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.categories.index'));
        $this->assertModelMissing($category);
    }

    public function test_invalid_and_duplicate_categories_are_rejected(): void
    {
        $this->signInAs();
        $category = Category::factory()->create();
        $this->post(route('admin.categories.store'), [
            'name' => '', 'slug' => $category->slug, 'parent_id' => 999, 'sort_order' => -1,
        ])->assertSessionHasErrors(['name', 'slug', 'parent_id', 'sort_order']);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_category_requests_reject_cycles_and_excessive_depth(): void
    {
        $this->signInAs();
        config(['blog.max_category_depth' => 2]);
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);
        $this->put(route('admin.categories.update', $root), [
            'name' => $root->name, 'slug' => $root->slug, 'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
        $this->post(route('admin.categories.store'), [
            'name' => 'Too deep', 'slug' => 'too-deep', 'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
        $this->assertNull($root->fresh()->parent_id);
    }

    public function test_edit_parent_options_exclude_self_and_descendants(): void
    {
        $this->signInAs();
        $root = Category::factory()->create();
        Category::factory()->create(['parent_id' => $root->id]);
        $other = Category::factory()->create();
        $this->get(route('admin.categories.edit', $root))->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->modelKeys() === [$other->id]);
    }

    public function test_deleting_a_root_reparents_children_and_preserves_posts(): void
    {
        $this->signInAs();
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);
        $post = Post::factory()->create(['category_id' => $root->id]);
        $this->delete(route('admin.categories.destroy', $root))->assertRedirect();
        $this->assertNull($child->fresh()->parent_id);
        $this->assertNull($post->fresh()->category_id);
    }

    public function test_category_management_requires_a_management_role(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->signInAs('author');
        $this->post(route('admin.categories.store'), [])->assertForbidden();
    }
}
