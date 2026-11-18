<?php

namespace Tests\Feature;

use App\Models\MediaImage;
use App\Models\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\BlogTestCase;

class MarkdownEditorTest extends BlogTestCase
{
    public function test_preview_uses_same_safe_renderer_as_public_posts(): void
    {
        $this->signInAs('editor');
        $body = "# Heading\n\n**Bold**\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))";
        $response = $this->postJson(route('admin.markdown.preview'), ['body' => $body])->assertOk();
        $html = $response->json('html');
        $this->assertStringContainsString('<h1>Heading</h1>', $html);
        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertSame((new Post(['body' => $body]))->renderedBody(), $html);
        $this->get(route('admin.posts.create'))->assertOk()->assertSee('Live Markdown preview')
            ->assertSee('Insert library image')->assertSee('Choose from media library');
    }

    public function test_preview_requires_management_access_and_limits_input(): void
    {
        $this->postJson(route('admin.markdown.preview'), ['body' => 'text'])->assertUnauthorized();
        $this->signInAs('author');
        $this->postJson(route('admin.markdown.preview'), ['body' => 'text'])->assertForbidden();
        $this->signInAs();
        $this->postJson(route('admin.markdown.preview'), ['body' => str_repeat('a', 200001)])->assertUnprocessable();
        $this->postJson(route('admin.markdown.preview'), ['body' => ''])->assertOk()->assertJsonPath('html', '');
    }

    public function test_html_editor_setting_preserves_markdown_until_saved_and_html_posts_keep_their_editor(): void
    {
        $this->signInAs('editor');
        config(['blog.editor' => 'html']);
        $this->get(route('admin.posts.create'))->assertOk()->assertSee('Body (HTML)')
            ->assertSee('data-html-surface', false)->assertSee('Numbered list')->assertSee('Insert library image')
            ->assertSee('Clear formatting')
            ->assertDontSee('data-markdown-preview', false)->assertDontSee('data-preview-url', false)
            ->assertDontSee('Live HTML preview');
        $post = Post::factory()->create(['body' => '**Original**']);
        $this->get(route('admin.posts.edit', $post))->assertOk()->assertSee('<strong>Original</strong>', false);
        $this->assertSame('markdown', $post->fresh()->body_format);
        $this->assertSame('**Original**', $post->fresh()->body);
        $post->update(['body_format' => 'html', 'body' => '<p><u>HTML</u></p>']);
        config(['blog.editor' => 'markdown']);
        $this->get(route('admin.posts.edit', $post))->assertOk()->assertSee('Body (HTML)')
            ->assertDontSee('data-markdown-preview', false);
        $this->get(route('admin.posts.create'))->assertOk()->assertSee('Body (Markdown)')
            ->assertSee('Live Markdown preview')->assertDontSee('Clear formatting');
        $this->assertSame('<p><u>HTML</u></p>', $post->renderedBody());
    }

    public function test_html_preview_and_public_rendering_allow_basic_formatting_but_strip_active_content(): void
    {
        $this->signInAs('editor');
        $body = '<h2>Heading</h2><p style="color:red" onclick="alert(1)"><strong>Bold</strong><em>Italic</em><u>Underlined</u></p><ol><li>Item</li></ol><blockquote>Quote</blockquote>'
            .'<script>alert(1)</script><iframe src="https://example.test"></iframe><svg onload="alert(1)"></svg>'
            .'<a href="jav&#x61;script:alert(1)">Bad</a><a href="java&#10;script:alert(1)">Bad</a>'
            .'<a href="https://example.test">Safe</a><img src="/img/large/test.jpg" alt="Photo" onerror="alert(1)">'
            .'<img src="data:image/svg+xml,evil"><a href="//example.test">Relative host</a>';
        $html = $this->postJson(route('admin.markdown.preview'), ['body' => $body, 'body_format' => 'html'])
            ->assertOk()->json('html');
        foreach (['<h2>Heading</h2>', '<strong>Bold</strong>', '<em>Italic</em>', '<u>Underlined</u>', '<ol><li>Item</li></ol>', '<blockquote>Quote</blockquote>', 'href="https://example.test"', 'src="/img/large/test.jpg" alt="Photo"'] as $safe) {
            $this->assertStringContainsString($safe, $html);
        }
        foreach (['<script', '<iframe', '<svg', 'onclick', 'onerror', 'style=', 'javascript:', 'data:', 'href="//'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $html);
        }
        $post = Post::factory()->published()->create(['body' => $body, 'body_format' => 'html']);
        $this->assertSame($html, $post->renderedBody());
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('<u>Underlined</u>', false)->assertDontSee('onclick=', false);
        $this->getJson('/api/posts/'.$post->slug)->assertOk()->assertJsonPath('data.body_format', 'html');
        $this->postJson(route('admin.markdown.preview'), ['body' => 'text', 'body_format' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('body_format');
        $this->postJson(route('admin.markdown.preview'), ['body' => str_repeat('a', 200001), 'body_format' => 'html'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
    }

    public function test_html_save_sanitizes_body_and_tracks_inline_media_including_stale_references(): void
    {
        Storage::fake('blog-images');
        $this->signInAs();
        $media = MediaImage::create(['filename' => 'main.jpg']);
        $inline = MediaImage::create(['filename' => 'inline.jpg']);
        $data = ['title' => 'HTML post', 'body_format' => 'html', 'status' => 'draft', 'images' => [$media->filename]];
        $this->post(route('admin.posts.store'), $data + ['body' => '<p onclick="evil()">Hello</p><img src="'.$inline->url('large').'" alt="Inline">'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $post = Post::firstOrFail();
        $this->assertSame('html', $post->body_format);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->getJson('/admin/media?unused=1')->assertJsonCount(0, 'images');
        $this->delete(route('admin.media.destroy', $inline))->assertSessionHasErrors('media');
        $this->putJson(route('admin.posts.update', $post), $data + ['slug' => $post->slug, 'body' => '<img src="/img/large/removed.jpg">'])
            ->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->putJson(route('admin.posts.update', $post), $data + ['slug' => $post->slug, 'body' => '<script>evil()</script>'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->putJson(route('admin.posts.update', $post), $data + ['slug' => $post->slug, 'body' => str_repeat('&', 200000)])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson(route('admin.posts.store'), array_replace($data, ['body_format' => 'invalid', 'body' => 'Text']))
            ->assertUnprocessable()->assertJsonValidationErrors('body_format');
    }

    public function test_format_migration_preserves_existing_markdown_content(): void
    {
        $post = Post::factory()->create(['body' => '**Keep me**']);
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('body_format'));
        $migration = require database_path('migrations/2026_10_31_110000_add_body_format_to_posts_table.php');
        $migration->up();
        $this->assertSame('markdown', $post->fresh()->body_format);
        $this->assertSame('**Keep me**', $post->fresh()->body);
    }
}
