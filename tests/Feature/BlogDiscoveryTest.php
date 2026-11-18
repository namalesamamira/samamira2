<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Tests\BlogTestCase;

class BlogDiscoveryTest extends BlogTestCase
{
    public function test_search_ranks_title_above_excerpt_above_body_and_supports_all_sorts(): void
    {
        $body = Post::factory()->published()->create(['title' => 'Alpha', 'body' => 'needle', 'excerpt' => '', 'created_at' => now()]);
        $excerpt = Post::factory()->published()->create(['title' => 'Beta', 'body' => 'Other', 'excerpt' => 'needle', 'created_at' => now()->subDay()]);
        $title = Post::factory()->published()->create(['title' => 'Needle', 'body' => 'Other', 'excerpt' => '', 'created_at' => now()->subDays(2)]);
        $this->get('/blog?q=needle&sort=relevance')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->modelKeys() === [$title->id, $excerpt->id, $body->id]);
        $this->get('/blog?q=needle&sort=alphabetical')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->modelKeys() === [$body->id, $excerpt->id, $title->id]);
        $this->get('/blog?q=needle&sort=created')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->modelKeys() === [$body->id, $excerpt->id, $title->id]);
    }

    public function test_multiword_search_requires_all_terms_and_treats_wildcards_literally(): void
    {
        $match = Post::factory()->published()->create(['title' => 'Blue sky 100%', 'body' => 'Two_words', 'excerpt' => '']);
        Post::factory()->published()->create(['title' => 'Blue', 'body' => 'TwoXwords', 'excerpt' => '']);
        $this->get('/blog?q=blue+sky')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->modelKeys() === [$match->id]);
        $this->get('/blog?q=100%25')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->modelKeys() === [$match->id]);
        $this->get('/blog?q=Two_words')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->modelKeys() === [$match->id]);
        $this->get('/blog?q=%27+OR+1%3D1')->assertOk()->assertViewHas('posts', fn ($posts) => $posts->isEmpty());
    }

    public function test_search_validates_sort_and_query_and_keeps_them_in_pagination(): void
    {
        $this->getJson('/blog?sort=unknown')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->getJson('/blog?q[]=invalid')->assertUnprocessable()->assertJsonValidationErrors('q');
        config(['blog.posts_per_page' => 1]);
        Post::factory()->published()->count(2)->create(['body' => 'needle']);
        $this->get('/blog?q=needle&sort=alphabetical')->assertOk()
            ->assertSee('q=needle&amp;sort=alphabetical&amp;page=2', false);
    }

    public function test_archives_and_related_posts_only_expose_published_content(): void
    {
        $author = Author::create(['name' => 'Writer', 'slug' => 'writer', 'bio' => 'Writer biography', 'email' => 'secret@example.test']);
        $tag = Tag::create(['name' => 'Topic', 'slug' => 'topic']);
        $category = Category::factory()->create();
        $post = Post::factory()->published()->create(['author_id' => $author->id, 'category_id' => $category->id]);
        $related = Post::factory()->published()->create(['author_id' => $author->id, 'category_id' => $category->id]);
        $tagged = Post::factory()->published()->create();
        $post->tags()->attach($tag);
        $tagged->tags()->attach($tag);
        $draft = Post::factory()->create(['author_id' => $author->id, 'category_id' => $category->id]);
        $draft->tags()->attach($tag);
        $future = Post::factory()->published()->create(['author_id' => $author->id, 'category_id' => $category->id, 'published_at' => now()->addDay()]);
        $this->get('/blog/tag/topic')->assertOk()->assertSee($post->title)->assertSee($tagged->title)->assertDontSee($draft->title);
        $this->get('/blog/author/writer')->assertOk()->assertSee($post->title)->assertSee('Writer biography')
            ->assertDontSee('secret@example.test')->assertDontSee($future->title)->assertDontSee($draft->title);
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('Related posts')->assertSee($related->title)
            ->assertSee($tagged->title)->assertDontSee($draft->title)->assertDontSee($future->title);
        $this->get('/blog/tag/missing')->assertNotFound();
        $this->get('/blog/author/missing')->assertNotFound();
    }

    public function test_article_renders_seo_social_metadata_and_safe_structured_data(): void
    {
        $post = Post::factory()->published()->create([
            'title' => 'Article title', 'seo_title' => 'Custom SEO title', 'seo_description' => 'A useful description',
            'images' => ['cover.jpg'], 'body' => '</script><script>alert(1)</script>',
        ]);
        $response = $this->get(route('blog.show', $post->slug))->assertOk()
            ->assertSee('<title>Custom SEO title</title>', false)
            ->assertSee('name="description" content="A useful description"', false)
            ->assertSee('property="og:title" content="Custom SEO title"', false)
            ->assertSee('property="og:image" content="'.asset('img/large/cover.jpg').'"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('rel="canonical" href="'.route('blog.show', $post->slug).'"', false);
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $match);
        $schema = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('BlogPosting', $schema['@type']);
        $this->assertSame('Article title', $schema['headline']);
        $this->assertSame([asset('img/large/cover.jpg')], $schema['image']);
        $this->get('/blog?q=article')->assertSee('name="robots" content="noindex,follow"', false);
    }

    public function test_feed_is_valid_xml_and_hides_nonpublic_posts(): void
    {
        $published = Post::factory()->published()->create(['title' => 'A & B <news>', 'excerpt' => 'An & excerpt']);
        $draft = Post::factory()->create();
        $future = Post::factory()->published()->create(['published_at' => now()->addDay()]);
        $response = $this->get(route('blog.feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertSame('A & B <news>', (string) $xml->channel->item->title);
        $this->assertSame(route('blog.show', $published->slug), (string) $xml->channel->item->link);
        $response->assertDontSee($draft->slug)->assertDontSee($future->slug);
    }

    public function test_seo_fallbacks_and_structured_data_escape_script_boundaries(): void
    {
        $post = Post::factory()->published()->create([
            'title' => 'Title </script><script>alert(1)</script>', 'seo_title' => null, 'seo_description' => null,
            'excerpt' => null, 'body' => '**Fallback description**',
        ]);
        $response = $this->get(route('blog.show', $post->slug))->assertOk()
            ->assertSee('name="description" content="Fallback description', false)
            ->assertDontSee('</script><script>alert(1)</script>', false);
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $match);
        $this->assertSame($post->title, json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['headline']);
        $this->get('/blog?page=2')->assertOk()->assertSee('rel="canonical" href="'.url('/blog').'?page=2"', false);
    }

    public function test_sitemap_includes_public_archives_and_articles_only(): void
    {
        $tag = Tag::create(['name' => 'Tag', 'slug' => 'tag']);
        $author = Author::create(['name' => 'Writer', 'slug' => 'writer']);
        $post = Post::factory()->published()->create(['author_id' => $author->id]);
        $post->tags()->attach($tag);
        $draft = Post::factory()->create();
        $response = $this->get('/sitemap.xml')->assertOk();
        $xml = simplexml_load_string($response->streamedContent());
        $this->assertNotFalse($xml);
        $urls = array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->url, false));
        $this->assertContains(route('blog.show', $post->slug), $urls);
        $this->assertContains(route('blog.tag', $tag->slug), $urls);
        $this->assertContains(route('blog.author', $author->slug), $urls);
        $this->assertNotContains(route('blog.show', $draft->slug), $urls);
    }
}
