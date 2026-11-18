<?php

use App\Models\Author;
use App\Models\Category;
use App\Models\MediaImage;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\BlogImageService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = config('database.connections.sqlite.database');
if (! $app->environment('testing')
    || config('database.default') !== 'sqlite'
    || ! str_starts_with(basename(dirname($database)), 'samamira-blog-e2e-')
    || realpath(dirname($database)) !== realpath(storage_path())) {
    throw new RuntimeException('Refusing to seed outside the isolated Playwright database.');
}

if (Artisan::call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
(new RolesAndPermissionsSeeder)->run();

foreach (['admin', 'editor', 'author'] as $role) {
    $user = User::factory()->create([
        'name' => ucfirst($role).' Browser Tester',
        'email' => "{$role}@blog.example.test",
        'password' => 'blog-test-password',
    ]);
    $user->assignRole($role);
}

$root = Category::factory()->create(['name' => 'Browser News', 'slug' => 'browser-news']);
$child = Category::factory()->create(['name' => 'Browser Updates', 'slug' => 'browser-updates', 'parent_id' => $root->id]);
for ($i = 1; $i <= 20; $i++) {
    Post::factory()->create(['title' => "Archive draft {$i}", 'slug' => "archive-draft-{$i}"]);
}

foreach ([
    ['title' => 'Browser Alpha', 'slug' => 'browser-alpha', 'category_id' => $root->id],
    ['title' => 'Browser Beta', 'slug' => 'browser-beta', 'category_id' => $child->id],
] as $data) {
    Post::factory()->published()->create($data + ['body' => "# Browser article\n\nSome **bold** content."]);
}
$alpha = Post::where('slug', 'browser-alpha')->firstOrFail();
$alpha->comments()->create(['author_name' => 'Approved Reader', 'author_email' => 'reader@example.test', 'body' => 'Visible browser comment', 'approved' => true]);
$alpha->comments()->create(['author_name' => 'Pending Reader', 'author_email' => 'pending@example.test', 'body' => 'Hidden browser comment']);
Post::factory()->create(['title' => 'Browser Draft', 'slug' => 'browser-draft']);
Post::factory()->published()->create(['title' => 'Browser Scheduled', 'slug' => 'browser-scheduled', 'published_at' => now()->addYear()]);
foreach (['Editable', 'Deletable', 'Keep'] as $title) {
    Post::factory()->create(['title' => "Browser {$title}", 'slug' => 'browser-'.strtolower($title)]);
}

$menu = Menu::create(['name' => 'Main', 'handle' => 'main']);
$menu->items()->create(['label' => 'Blog', 'type' => 'page_blog_index', 'sort_order' => 0]);
$menu->items()->create(['label' => 'Browser News', 'type' => 'category', 'linked_id' => $root->id, 'sort_order' => 1]);

$image = app(BlogImageService::class)->store(UploadedFile::fake()->image('seed.jpg', 800, 400));
Post::query()->update(['images' => json_encode([$image], JSON_THROW_ON_ERROR)]);
MediaImage::create(['filename' => $image, 'original_name' => 'Reusable seed image.jpg', 'alt' => 'Seed image']);
$author = Author::create(['name' => 'Browser Writer', 'slug' => 'browser-writer', 'bio' => 'Browser writer biography']);
$tag = Tag::create(['name' => 'Browser Topic', 'slug' => 'browser-topic']);
$alpha->update(['author_id' => $author->id, 'seo_title' => 'Browser Alpha SEO', 'seo_description' => 'Browser Alpha description']);
$alpha->tags()->attach($tag);
$beta = Post::where('slug', 'browser-beta')->firstOrFail();
$beta->update(['author_id' => $author->id]);
$beta->tags()->attach($tag);
