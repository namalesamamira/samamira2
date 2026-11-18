<?php

namespace Tests\Feature;

use App\Models\Post;
use Tests\BlogTestCase;

class MediaLibraryMigrationTest extends BlogTestCase
{
    public function test_upgrade_catalogues_unique_local_images_without_changing_posts_or_existing_comments(): void
    {
        $migration = require database_path('migrations/2026_10_30_230000_add_comment_moderation_and_media_library.php');
        $migration->down();
        $images = ['second.png', 'first.jpg', 'https://external.test/image.jpg', '/legacy/image.gif'];
        $post = Post::factory()->create(['images' => $images]);
        Post::factory()->create(['images' => ['first.jpg']]);
        $comment = $post->comments()->create(['author_name' => 'Reader', 'author_email' => 'reader@example.test', 'body' => 'Approved', 'approved' => true]);
        $migration->up();
        $this->assertSame($images, $post->fresh()->images);
        $this->assertDatabaseCount('media_images', 2);
        $this->assertDatabaseHas('media_images', ['filename' => 'first.jpg', 'focal_x' => 50, 'focal_y' => 50]);
        $this->assertDatabaseHas('media_images', ['filename' => 'second.png']);
        $this->assertTrue($comment->fresh()->approved);
        $this->assertNull($comment->fresh()->rejected_at);
    }
}
