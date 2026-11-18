<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Models\User;
use App\Services\MenuTreeService;
use Tests\BlogTestCase;

class BlogTableTest extends BlogTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/blogs/table')->assertRedirect(route('login'));
        $this->delete('/blogs/table/1')->assertRedirect(route('login'));
    }

    public function test_users_without_a_management_role_cannot_access_the_table(): void
    {
        $this->actingAs(User::factory()->create())->get('/blogs/table')->assertForbidden();
        $this->signInAs('author');
        $this->get('/blogs/table')->assertForbidden();
    }

    public function test_admin_sees_all_post_states_and_edit_and_delete_actions(): void
    {
        $this->signInAs();
        $category = Category::factory()->create(['name' => 'Updates']);
        $author = Author::create(['name' => 'Blog Author', 'slug' => 'blog-author']);
        $draft = Post::factory()->create(['title' => 'Unpublished draft', 'category_id' => $category->id, 'author_id' => $author->id]);
        Post::factory()->published()->create(['title' => 'Published article']);
        Post::factory()->published()->create(['title' => 'Scheduled article', 'published_at' => now()->addDay()]);

        $this->get('/blogs/table')->assertOk()
            ->assertViewIs('blog.table')
            ->assertSee('Blog posts')
            ->assertSee('Actions')
            ->assertSee('Unpublished draft')->assertSee('Published article')->assertSee('Scheduled article')
            ->assertSee('Updates')->assertSee('Blog Author')
            ->assertSee('Uncategorized')->assertSee('No author')->assertSee('Not scheduled')
            ->assertSee(route('admin.posts.edit', $draft), false)
            ->assertSee(route('blogs.table.destroy', $draft), false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_editor_can_edit_but_cannot_delete(): void
    {
        $this->signInAs('editor');
        $post = Post::factory()->create();

        $this->get('/blogs/table')->assertOk()
            ->assertSee(route('admin.posts.edit', $post), false)
            ->assertDontSee(route('blogs.table.destroy', $post), false);
        $this->get(route('admin.posts.edit', $post))->assertOk()->assertViewIs('admin.posts.form');
        $this->delete(route('blogs.table.destroy', $post))->assertForbidden();
        $this->assertModelExists($post);
    }

    public function test_deletion_returns_to_the_table_and_removes_related_records(): void
    {
        $this->signInAs();
        $post = Post::factory()->create();
        $post->comments()->create(['author_name' => 'Reader', 'author_email' => 'reader@example.test', 'body' => 'Hello']);
        $post->legacyImages()->create(['path' => '/test.jpg']);

        $this->delete(route('blogs.table.destroy', $post))
            ->assertRedirect(route('blogs.table'))->assertSessionHas('status', 'Post deleted.');
        $this->assertModelMissing($post);
        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->delete(route('blogs.table.destroy', $post))->assertNotFound();
    }

    public function test_table_has_an_empty_state(): void
    {
        $this->signInAs();
        $this->get('/blogs/table')->assertOk()->assertSee('No posts yet.');
    }

    public function test_deletion_invalidates_a_cached_menu_link_to_the_post(): void
    {
        $this->signInAs();
        $post = Post::factory()->create();
        $menu = Menu::factory()->create();
        $menu->items()->create(['label' => 'Post', 'type' => 'post', 'linked_id' => $post->id]);
        $service = app(MenuTreeService::class);
        $this->assertSame(route('blog.show', $post->slug), $service->tree($menu->handle)[0]['url']);
        $this->delete(route('blogs.table.destroy', $post))->assertRedirect(route('blogs.table'));
        $this->assertSame('#', $service->tree($menu->handle)[0]['url']);
    }

    public function test_table_paginates_twenty_posts_in_stable_newest_first_order(): void
    {
        $this->signInAs();
        $posts = Post::factory()->count(21)->create();

        $this->get('/blogs/table')->assertOk()
            ->assertViewHas('posts', fn ($page) => $page->count() === 20 && $page->first()->id === $posts->last()->id)
            ->assertDontSee($posts->first()->title);
        $this->get('/blogs/table?page=2')->assertOk()->assertSee($posts->first()->title);
    }

    public function test_table_escapes_post_titles(): void
    {
        $this->signInAs();
        Post::factory()->create(['title' => '<script>alert("post")</script>']);
        $this->get('/blogs/table')->assertOk()
            ->assertSee('<script>alert("post")</script>')
            ->assertDontSee('<script>alert("post")</script>', false);
    }
}
