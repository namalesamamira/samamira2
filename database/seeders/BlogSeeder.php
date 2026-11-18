<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $author = Author::create(['name' => 'Admin', 'slug' => 'admin']);

        $news = Category::create(['name' => 'News', 'slug' => 'news']);
        $updates = Category::create(['name' => 'Updates', 'slug' => 'updates', 'parent_id' => $news->id]);
        Category::create(['name' => 'Releases', 'slug' => 'releases', 'parent_id' => $updates->id]);
        $guides = Category::create(['name' => 'Guides', 'slug' => 'guides']);

        foreach ([$news, $updates, $guides] as $category) {
            Post::create([
                'title' => "Welcome to {$category->name}",
                'slug' => Str::slug("welcome-to-{$category->name}"),
                'excerpt' => "An introductory post for {$category->name}.",
                'body' => "# Hello\n\nThis is a sample post in **{$category->name}**.",
                'category_id' => $category->id,
                'author_id' => $author->id,
                'status' => 'published',
                'published_at' => now(),
            ]);
        }

        $main = Menu::create(['name' => 'Main', 'handle' => 'main']);
        $main->items()->create(['label' => 'Blog', 'type' => 'page_blog_index', 'sort_order' => 0]);
        $main->items()->create(['label' => 'News', 'type' => 'category', 'linked_id' => $news->id, 'sort_order' => 1]);

        $footer = Menu::create(['name' => 'Footer', 'handle' => 'footer']);
        $footer->items()->create(['label' => 'Guides', 'type' => 'category', 'linked_id' => $guides->id, 'sort_order' => 0]);
    }
}
