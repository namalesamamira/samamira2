<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\BlogTestCase;

class PostImageMigrationTest extends BlogTestCase
{
    public function test_migration_preserves_legacy_images_in_sort_order(): void
    {
        $post = Post::factory()->create();
        $post->legacyImages()->create(['path' => '/second.jpg', 'sort_order' => 2]);
        $post->legacyImages()->create(['path' => '/first.jpg', 'sort_order' => 1]);
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('images'));
        $migration = require database_path('migrations/2026_10_30_110000_add_images_to_posts_table.php');
        $migration->up();
        $this->assertSame(['/first.jpg', '/second.jpg'], $post->fresh()->images);
        $this->assertSame(asset('first.jpg'), $post->fresh()->mainImageUrl());
        $this->assertDatabaseCount('post_images', 2);
    }
}
