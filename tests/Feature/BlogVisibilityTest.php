<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BlogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_posts_are_visible_and_drafts_are_not(): void
    {
        $published = Post::factory()->published()->create(['title' => 'Published Post']);
        $draft = Post::factory()->create(['title' => 'Draft Post']);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('Published Post')
            ->assertDontSee('Draft Post');
    }

    public function test_a_draft_post_404s_on_its_show_page(): void
    {
        $draft = Post::factory()->create();

        $this->get(route('blog.show', $draft->slug))->assertNotFound();
    }

    public function test_category_page_lists_descendant_posts(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $post = Post::factory()->published()->create(['category_id' => $child->id, 'title' => 'Nested Post']);

        $this->get(route('blog.category', $parent->slug))
            ->assertOk()
            ->assertSee('Nested Post');
    }
}
