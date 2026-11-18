<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Services\BlogImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BlogTestCase;

class PostImagesTest extends BlogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('blog-images');
    }

    public static function formats(): array
    {
        return [['jpg', IMAGETYPE_JPEG], ['png', IMAGETYPE_PNG], ['gif', IMAGETYPE_GIF]];
    }

    #[DataProvider('formats')]
    public function test_uploads_preserve_originals_and_generate_each_exact_size(string $extension, int $type): void
    {
        $this->signInAs();
        $file = UploadedFile::fake()->image("image.{$extension}", 800, 400);
        $original = file_get_contents($file->getRealPath());
        $name = $this->postJson(route('admin.post-images.store'), ['files' => [$file]])
            ->assertCreated()->json('images.0.filename');
        $disk = Storage::disk('blog-images');
        $this->assertSame($original, $disk->get("full/{$name}"));
        foreach (['thumb' => [120, 120], 'medium' => [420, 240], 'large' => [1100, 720]] as $size => $dimensions) {
            $info = getimagesize($disk->path("{$size}/{$name}"));
            $this->assertSame($dimensions, array_slice($info, 0, 2));
            $this->assertSame($type, $info[2]);
        }
        $this->get("/img/thumb/{$name}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_custom_named_sizes_are_created_without_changing_originals(): void
    {
        $sizes = app(BlogImageService::class)->sizes();
        config(['blog.image_sizes' => $sizes + ['square' => [32, 32]]]);
        $name = app(BlogImageService::class)->store(UploadedFile::fake()->image('custom.png', 100, 50));
        $this->assertSame([32, 32], array_slice(getimagesize(Storage::disk('blog-images')->path("square/{$name}")), 0, 2));
        Storage::disk('blog-images')->assertExists("full/{$name}");
    }

    public function test_resizing_center_crops_without_stretching(): void
    {
        $source = imagecreatetruecolor(300, 100);
        imagefilledrectangle($source, 0, 0, 99, 99, imagecolorallocate($source, 255, 0, 0));
        imagefilledrectangle($source, 100, 0, 199, 99, imagecolorallocate($source, 0, 255, 0));
        imagefilledrectangle($source, 200, 0, 299, 99, imagecolorallocate($source, 0, 0, 255));
        ob_start();
        imagepng($source);
        $file = UploadedFile::fake()->createWithContent('crop.png', ob_get_clean());
        imagedestroy($source);
        $name = app(BlogImageService::class)->store($file);
        $thumb = imagecreatefrompng(Storage::disk('blog-images')->path("thumb/{$name}"));
        $color = imagecolorsforindex($thumb, imagecolorat($thumb, 0, 0));
        $this->assertSame([0, 255, 0], [$color['red'], $color['green'], $color['blue']]);
        imagedestroy($thumb);
    }

    public function test_png_and_gif_transparency_is_preserved(): void
    {
        foreach (['png', 'gif'] as $extension) {
            $source = imagecreatetruecolor(100, 100);
            imagealphablending($source, false);
            imagesavealpha($source, true);
            $clear = imagecolorallocatealpha($source, 0, 0, 0, 127);
            imagefill($source, 0, 0, $clear);
            imagecolortransparent($source, $clear);
            imagefilledrectangle($source, 25, 25, 75, 75, imagecolorallocate($source, 0, 255, 0));
            ob_start();
            $extension === 'png' ? imagepng($source) : imagegif($source);
            $file = UploadedFile::fake()->createWithContent("transparent.{$extension}", ob_get_clean());
            imagedestroy($source);
            $name = app(BlogImageService::class)->store($file);
            $thumbnail = imagecreatefromstring(Storage::disk('blog-images')->get("thumb/{$name}"));
            if ($extension === 'png') {
                $this->assertSame(127, imagecolorsforindex($thumbnail, imagecolorat($thumbnail, 0, 0))['alpha']);
            } else {
                $this->assertGreaterThanOrEqual(0, imagecolortransparent($thumbnail));
                $this->assertSame(imagecolortransparent($thumbnail), imagecolorat($thumbnail, 0, 0));
            }
            imagedestroy($thumbnail);
        }
    }

    public function test_multi_upload_create_and_update_persist_ordered_image_arrays(): void
    {
        $this->signInAs();
        $names = array_column($this->postJson(route('admin.post-images.store'), [
            'files' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertCreated()->json('images'), 'filename');
        $order = array_reverse($names);
        $this->post(route('admin.posts.store'), [
            'title' => 'Images article', 'body' => 'Body', 'status' => 'draft', 'images' => $order,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.posts.index'));
        $post = Post::where('slug', 'images-article')->firstOrFail();
        $this->assertSame($order, $post->images);
        $this->assertSame(asset("img/large/{$order[0]}"), $post->mainImageUrl('large'));

        $this->put(route('admin.posts.update', $post), [
            'title' => $post->title, 'slug' => $post->slug, 'body' => 'Body', 'status' => 'draft', 'images' => $names,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($names, $post->fresh()->images);
        $this->put(route('admin.posts.update', $post), [
            'title' => $post->title, 'slug' => $post->slug, 'body' => 'Body', 'status' => 'draft', 'images' => [$names[1]],
        ])->assertSessionHasNoErrors();
        $this->assertSame([$names[1]], $post->fresh()->images);
    }

    public function test_post_saves_require_a_main_image_and_reject_duplicates_or_unowned_files(): void
    {
        $this->signInAs();
        $data = ['title' => 'Invalid images', 'body' => 'Body', 'status' => 'draft'];
        $this->postJson(route('admin.posts.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->postJson(route('admin.posts.store'), $data + ['images' => ['someone-elses.jpg']])
            ->assertUnprocessable()->assertJsonValidationErrors('images.0');
        $name = $this->postJson(route('admin.post-images.store'), ['files' => [UploadedFile::fake()->image('own.jpg')]])
            ->assertCreated()->json('images.0.filename');
        $this->postJson(route('admin.posts.store'), $data + ['images' => [$name, $name]])
            ->assertUnprocessable()->assertJsonValidationErrors('images.0');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_library_uploads_can_be_reused_by_another_editor(): void
    {
        $this->signInAs();
        $name = $this->postJson(route('admin.post-images.store'), ['files' => [UploadedFile::fake()->image('own.jpg')]])
            ->assertCreated()->json('images.0.filename');
        $this->signInAs('editor');
        $this->postJson(route('admin.posts.store'), [
            'title' => 'Reused', 'body' => 'Body', 'status' => 'draft', 'images' => [$name],
        ])->assertRedirect(route('admin.posts.index'))->assertSessionHasNoErrors();
    }

    public function test_invalid_unsupported_and_oversized_uploads_do_not_write_files(): void
    {
        $this->signInAs();
        foreach ([
            UploadedFile::fake()->createWithContent('fake.jpg', 'not an image'),
            UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->image('big.jpg')->size(10241),
        ] as $file) {
            $this->postJson(route('admin.post-images.store'), ['files' => [$file]])
                ->assertUnprocessable()->assertJsonValidationErrors('files.0');
        }
        $this->assertSame([], Storage::disk('blog-images')->allFiles());
    }

    public function test_uploads_require_an_admin_or_editor(): void
    {
        $this->postJson(route('admin.post-images.store'), [])->assertUnauthorized();
        $this->signInAs('author');
        $this->postJson(route('admin.post-images.store'), [])->assertForbidden();
        $this->signInAs('editor');
        $this->postJson(route('admin.post-images.store'), ['files' => [UploadedFile::fake()->image('editor.jpg')]])
            ->assertCreated();
    }

    public function test_blog_uses_first_image_above_title_and_does_not_render_attachments(): void
    {
        $category = Category::factory()->create();
        $post = Post::factory()->published()->create(['title' => 'Image article', 'category_id' => $category->id, 'images' => ['main.jpg', 'attachment.jpg']]);
        foreach ([route('blog.index'), route('blog.category', $category->slug)] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder([asset('img/thumb/main.jpg'), '<h2'], false)
                ->assertDontSee('attachment.jpg');
        }
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSeeInOrder([asset('img/large/main.jpg'), '<h1'], false)
            ->assertDontSee('attachment.jpg');
        $this->getJson("/api/posts/{$post->slug}")->assertOk()->assertJsonPath('data.images', ['main.jpg', 'attachment.jpg'])
            ->assertJsonPath('data.main_image', asset('img/large/main.jpg'));
    }

    public function test_missing_and_invalid_image_paths_are_not_served(): void
    {
        foreach (['/img/full/missing.jpg', '/img/unknown/missing.jpg', '/img/full/code.php', '/img/full/.hidden.jpg'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }
}
