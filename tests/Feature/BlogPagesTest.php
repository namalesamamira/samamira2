<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Tests\BlogTestCase;

class BlogPagesTest extends BlogTestCase
{
    public function test_public_pages_have_empty_and_not_found_states(): void
    {
        $category = Category::factory()->create();
        $this->get('/blog')->assertOk()->assertSee('No posts yet.');
        $this->get(route('blog.category', $category->slug))->assertOk()->assertSee('No posts in this category.');
        $this->get('/blog/missing')->assertNotFound();
        $this->get('/blog/category/missing')->assertNotFound();
    }

    public function test_search_matches_title_or_body_but_never_drafts(): void
    {
        $title = Post::factory()->published()->create(['title' => 'Needle in title']);
        $body = Post::factory()->published()->create(['body' => 'A needle in the body']);
        $other = Post::factory()->published()->create(['title' => 'Unrelated', 'body' => 'Unrelated']);
        Post::factory()->create(['title' => 'Needle draft']);
        $this->get('/blog?q=needle')->assertOk()->assertSee($title->title)->assertSee($body->title)
            ->assertDontSee($other->title)->assertDontSee('Needle draft');
    }

    public function test_public_index_and_category_exclude_future_and_undated_posts(): void
    {
        $category = Category::factory()->create();
        $future = Post::factory()->published()->create(['category_id' => $category->id, 'published_at' => now()->addDay()]);
        $undated = Post::factory()->create(['category_id' => $category->id, 'status' => 'published']);
        foreach (['/blog', route('blog.category', $category->slug)] as $url) {
            $this->get($url)->assertOk()->assertDontSee($future->title)->assertDontSee($undated->title);
        }
    }

    public function test_post_renders_markdown_and_only_approved_comments(): void
    {
        $post = Post::factory()->published()->create(['body' => '# Article heading']);
        foreach ([true => 'Approved comment', false => 'Pending comment'] as $approved => $body) {
            $post->comments()->create(['author_name' => 'Reader', 'author_email' => 'reader@example.test', 'body' => $body, 'approved' => (bool) $approved]);
        }

        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('<h1>Article heading</h1>', false)
            ->assertSee('Approved comment')->assertDontSee('Pending comment');
    }

    public function test_scheduled_and_undated_posts_cannot_be_opened_directly(): void
    {
        $future = Post::factory()->published()->create(['published_at' => now()->addDay()]);
        $undated = Post::factory()->create(['status' => 'published']);
        foreach ([$future, $undated] as $post) {
            $this->get(route('blog.show', $post->slug))->assertNotFound();
        }
    }

    public function test_category_page_has_ancestor_breadcrumbs_and_excludes_other_branches(): void
    {
        $root = Category::factory()->create(['name' => 'Root']);
        $child = Category::factory()->create(['name' => 'Child', 'parent_id' => $root->id]);
        $unrelated = Post::factory()->published()->create(['title' => 'Other branch']);
        $this->get(route('blog.category', $child->slug))->assertOk()->assertSeeInOrder(['Root', 'Child'])
            ->assertDontSee($unrelated->title);
    }

    public function test_public_posts_paginate_using_configured_page_size(): void
    {
        config(['blog.posts_per_page' => 2]);
        Post::factory()->published()->count(3)->create();
        $this->get('/blog')->assertOk()->assertViewHas('posts', fn ($page) => $page->count() === 2 && $page->total() === 3);
        $this->get('/blog?page=2')->assertOk()->assertViewHas('posts', fn ($page) => $page->count() === 1);
    }
}
