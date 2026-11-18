<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\BlogTestCase;

class AdminPostTest extends BlogTestCase
{
    public function test_post_management_pages_render(): void
    {
        $this->signInAs();
        $post = Post::factory()->create();
        $this->get(route('admin.posts.index'))->assertOk()->assertSee($post->title);
        $this->get(route('admin.posts.create'))->assertOk()->assertSee('New post');
        $this->get(route('admin.posts.edit', $post))->assertOk()->assertSee($post->title);
    }

    public function test_creating_a_post_generates_a_unique_slug_and_syncs_relationships(): void
    {
        $this->signInAs();
        Post::factory()->create(['slug' => 'a-new-post']);
        $category = Category::factory()->create();
        $author = Author::create(['name' => 'Writer', 'slug' => 'writer']);
        $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);
        Storage::fake('blog-images');
        $image = $this->postJson(route('admin.post-images.store'), [
            'files' => [UploadedFile::fake()->image('post.jpg')],
        ])->assertCreated()->json('images.0.filename');

        $this->post(route('admin.posts.store'), [
            'title' => 'A new post', 'body' => '**Hello**', 'status' => 'published',
            'published_at' => '2025-01-01 10:00:00', 'category_id' => $category->id,
            'author_id' => $author->id, 'tags' => [$tag->id], 'seo_title' => 'SEO title',
            'images' => [$image],
        ])->assertRedirect(route('admin.posts.index'))->assertSessionHasNoErrors();

        $post = Post::where('slug', 'a-new-post-1')->firstOrFail();
        $this->assertSame($category->id, $post->category_id);
        $this->assertSame($author->id, $post->author_id);
        $this->assertSame([$tag->id], $post->tags->modelKeys());
        $this->assertSame('SEO title', $post->seo_title);
    }

    public function test_updating_a_post_keeps_its_slug_and_replaces_then_clears_tags(): void
    {
        $this->signInAs('editor');
        $post = Post::factory()->create(['images' => ['existing.jpg']]);
        $old = Tag::create(['name' => 'Old', 'slug' => 'old']);
        $new = Tag::create(['name' => 'New', 'slug' => 'new']);
        $post->tags()->attach($old);
        $data = ['title' => 'Changed title', 'slug' => $post->slug, 'body' => 'Changed body', 'status' => 'draft', 'images' => $post->images];

        $this->put(route('admin.posts.update', $post), $data + ['tags' => [$new->id]])
            ->assertRedirect(route('admin.posts.index'))->assertSessionHasNoErrors();
        $this->assertSame('Changed title', $post->fresh()->title);
        $this->assertSame([$new->id], $post->fresh()->tags->modelKeys());
        $this->put(route('admin.posts.update', $post), $data)->assertSessionHasNoErrors();
        $this->assertCount(0, $post->fresh()->tags);
    }

    public function test_invalid_post_data_is_rejected_without_writing(): void
    {
        $this->signInAs();
        $this->post(route('admin.posts.store'), [
            'title' => '', 'body' => '', 'status' => 'invalid', 'category_id' => 999,
            'author_id' => 999, 'tags' => [999], 'published_at' => 'not-a-date',
        ])->assertSessionHasErrors(['title', 'body', 'status', 'category_id', 'author_id', 'tags.0', 'published_at']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_duplicate_slug_cannot_replace_another_post(): void
    {
        $this->signInAs();
        $existing = Post::factory()->create();
        $post = Post::factory()->create();
        $this->put(route('admin.posts.update', $post), [
            'title' => 'Changed', 'slug' => $existing->slug, 'body' => 'Body', 'status' => 'draft',
        ])->assertSessionHasErrors('slug');
        $this->assertNotSame('Changed', $post->fresh()->title);
    }

    public function test_admin_delete_keeps_the_existing_redirect(): void
    {
        $this->signInAs();
        $post = Post::factory()->create();
        $this->delete(route('admin.posts.destroy', $post))->assertRedirect(route('admin.posts.index'));
        $this->assertModelMissing($post);
    }

    public function test_guests_and_authors_cannot_write_admin_posts(): void
    {
        $this->post(route('admin.posts.store'), [])->assertRedirect(route('login'));
        $this->signInAs('author');
        $post = Post::factory()->create();
        $this->get(route('admin.posts.index'))->assertForbidden();
        $this->post(route('admin.posts.store'), [])->assertForbidden();
        $this->put(route('admin.posts.update', $post), [])->assertForbidden();
        $this->delete(route('admin.posts.destroy', $post))->assertForbidden();
    }
}
