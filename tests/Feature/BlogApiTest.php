<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\RateLimiter;
use Tests\BlogTestCase;

class BlogApiTest extends BlogTestCase
{
    public function test_posts_api_only_lists_currently_published_posts_newest_first(): void
    {
        Post::factory()->create();
        Post::factory()->published()->create(['published_at' => now()->addDay()]);
        Post::factory()->create(['status' => 'published']);
        $old = Post::factory()->published()->create(['published_at' => now()->subDays(2)]);
        $new = Post::factory()->published()->create();
        $this->getJson('/api/posts')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)->assertJsonPath('data.1.id', $old->id)
            ->assertJsonStructure(['data', 'links', 'meta' => ['total', 'per_page', 'current_page']]);
    }

    public function test_post_detail_serializes_relationships_without_author_email(): void
    {
        $author = Author::create(['name' => 'Writer', 'slug' => 'writer', 'email' => 'private@example.test']);
        $category = Category::factory()->create();
        $tag = Tag::create(['name' => 'Tag', 'slug' => 'tag']);
        $post = Post::factory()->published()->create(['author_id' => $author->id, 'category_id' => $category->id]);
        $post->tags()->attach($tag);
        $post->update(['images' => ['/first.jpg', '/second.jpg']]);
        $this->getJson("/api/posts/{$post->slug}")->assertOk()
            ->assertJsonPath('data.author.name', 'Writer')->assertJsonMissingPath('data.author.email')
            ->assertJsonPath('data.category.id', $category->id)->assertJsonPath('data.tags.0.slug', 'tag')
            ->assertJsonPath('data.images', ['/first.jpg', '/second.jpg']);
    }

    public function test_api_detail_rejects_drafts_scheduled_and_missing_posts(): void
    {
        $draft = Post::factory()->create();
        $future = Post::factory()->published()->create(['published_at' => now()->addDay()]);
        foreach ([$draft->slug, $future->slug, 'missing-post'] as $slug) {
            $this->getJson("/api/posts/{$slug}")->assertNotFound()->assertJsonStructure(['message']);
        }
    }

    public function test_categories_tags_and_authors_have_basic_read_endpoints(): void
    {
        $category = Category::factory()->create();
        Tag::create(['name' => 'Zebra', 'slug' => 'zebra']);
        Tag::create(['name' => 'Alpha', 'slug' => 'alpha']);
        Author::create(['name' => 'Writer', 'slug' => 'writer', 'email' => 'hidden@example.test']);
        $this->getJson('/api/categories')->assertOk()->assertJsonPath('data.0.id', $category->id);
        $this->getJson("/api/categories/{$category->slug}")->assertOk()->assertJsonPath('data.id', $category->id);
        $this->getJson('/api/categories/missing')->assertNotFound();
        $this->getJson('/api/tags')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.name', 'Alpha');
        $this->getJson('/api/authors')->assertOk()->assertJsonPath('data.0.name', 'Writer')
            ->assertJsonMissingPath('data.0.email');
    }

    public function test_menu_api_returns_resolved_nested_items_and_missing_menu_is_empty(): void
    {
        $menu = Menu::factory()->create();
        $parent = $menu->items()->create(['label' => 'Blog', 'type' => 'page_blog_index']);
        $menu->items()->create(['label' => 'Child', 'type' => 'url', 'url' => '/child', 'parent_id' => $parent->id]);
        $this->getJson("/api/menus/{$menu->handle}")->assertOk()
            ->assertJsonPath('data.0.url', route('blog.index'))
            ->assertJsonPath('data.0.children.0.url', '/child');
        $this->getJson('/api/menus/missing')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_posts_api_paginates_at_twenty(): void
    {
        Post::factory()->published()->count(21)->create();
        $this->getJson('/api/posts')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 21);
        $this->getJson('/api/posts?page=2')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_api_rate_limit_depends_on_user_role(): void
    {
        $limiter = RateLimiter::limiter('api');
        $request = request();
        $request->setUserResolver(fn () => null);
        $this->assertSame(30, $limiter($request)->maxAttempts);
        $editor = $this->signInAs('editor');
        $request->setUserResolver(fn () => $editor);
        $this->assertSame(120, $limiter($request)->maxAttempts);
        $admin = $this->signInAs();
        $request->setUserResolver(fn () => $admin);
        $this->assertSame(300, $limiter($request)->maxAttempts);
    }
}
