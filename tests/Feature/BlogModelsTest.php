<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Services\PostService;
use Illuminate\Support\Carbon;
use Tests\BlogTestCase;

class BlogModelsTest extends BlogTestCase
{
    public function test_slug_service_normalizes_collisions_and_can_ignore_the_current_post(): void
    {
        $service = app(PostService::class);
        $post = Post::factory()->create(['slug' => 'hello-world']);
        Post::factory()->create(['slug' => 'hello-world-1']);
        $this->assertSame('hello-world-2', $service->uniqueSlug('Hello World!'));
        $this->assertSame('hello-world', $service->uniqueSlug('Hello World!', $post->id));
    }

    public function test_post_relationships_and_casts(): void
    {
        $author = Author::create(['name' => 'Writer', 'slug' => 'writer']);
        $category = Category::factory()->create();
        $post = Post::factory()->published()->create(['category_id' => $category->id, 'author_id' => $author->id]);
        $tag = Tag::create(['name' => 'Tag', 'slug' => 'tag']);
        $post->tags()->attach($tag);
        $comment = $post->comments()->create(['author_name' => 'Reader', 'author_email' => 'reader@example.test', 'body' => 'Hello', 'approved' => 1]);
        $image = $post->legacyImages()->create(['path' => '/image.jpg']);
        $this->assertTrue($post->category->is($category));
        $this->assertTrue($post->author->is($author));
        $this->assertTrue($author->posts->first()->is($post));
        $this->assertTrue($category->posts->first()->is($post));
        $this->assertTrue($tag->posts->first()->is($post));
        $this->assertTrue($comment->post->is($post));
        $this->assertTrue($image->post->is($post));
        $this->assertTrue($comment->approved);
        $this->assertInstanceOf(Carbon::class, $post->published_at);
    }

    public function test_post_body_renders_markdown(): void
    {
        $post = new Post(['body' => "# Heading\n\nSome **bold** text."]);
        $this->assertStringContainsString('<h1>Heading</h1>', $post->renderedBody());
        $this->assertStringContainsString('<strong>bold</strong>', $post->renderedBody());
    }

    public function test_only_approved_comments_are_selected(): void
    {
        $post = Post::factory()->create();
        $post->comments()->create(['author_name' => 'Pending', 'author_email' => 'pending@example.test', 'body' => 'Pending']);
        $approved = $post->comments()->create(['author_name' => 'Approved', 'author_email' => 'approved@example.test', 'body' => 'Approved', 'approved' => true]);
        $this->assertSame([$approved->id], Comment::approved()->pluck('id')->all());
    }

    public function test_category_roots_children_and_descendants(): void
    {
        $root = Category::factory()->create();
        $later = Category::factory()->create(['parent_id' => $root->id, 'sort_order' => 2]);
        $earlier = Category::factory()->create(['parent_id' => $root->id, 'sort_order' => 1]);
        $grandchild = Category::factory()->create(['parent_id' => $later->id]);
        $this->assertSame([$root->id], Category::roots()->pluck('id')->all());
        $this->assertSame([$earlier->id, $later->id], $root->children->modelKeys());
        $this->assertEqualsCanonicalizing([$root->id, $earlier->id, $later->id, $grandchild->id], $root->descendantIds());
        $this->assertTrue($grandchild->parent->is($later));
    }
}
