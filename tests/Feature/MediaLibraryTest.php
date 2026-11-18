<?php

namespace Tests\Feature;

use App\Models\MediaImage;
use App\Models\Post;
use App\Services\BlogImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\BlogTestCase;

class MediaLibraryTest extends BlogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('blog-images');
    }

    private function upload(): MediaImage
    {
        $name = $this->postJson(route('admin.post-images.store'), ['files' => [UploadedFile::fake()->image('library.jpg', 600, 300)]])
            ->assertCreated()->json('images.0.filename');

        return MediaImage::where('filename', $name)->firstOrFail();
    }

    public function test_library_lists_searches_and_reuses_uploaded_images_across_sessions(): void
    {
        $this->signInAs();
        $media = $this->upload();
        $this->signInAs('editor');
        $this->getJson('/admin/media?q=library')->assertOk()->assertJsonPath('images.0.filename', $media->filename);
        $this->get('/admin/media')->assertOk()->assertSee('library.jpg');
        $this->post(route('admin.posts.store'), ['title' => 'Reuse', 'body' => 'Body', 'status' => 'draft', 'images' => [$media->filename]])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([$media->filename], Post::firstOrFail()->images);
    }

    public function test_metadata_updates_render_alt_caption_and_regenerate_focal_crops(): void
    {
        $this->signInAs();
        $media = $this->upload();
        $original = Storage::disk('blog-images')->get("full/{$media->filename}");
        $this->get(route('admin.media.edit', $media))->assertOk();
        $this->put(route('admin.media.update', $media), [
            'alt' => 'Descriptive image', 'caption' => 'Photograph caption', 'focal_x' => 10, 'focal_y' => 90,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(10, $media->fresh()->focal_x);
        $this->assertSame($original, Storage::disk('blog-images')->get("full/{$media->filename}"));
        $post = Post::factory()->published()->create(['images' => [$media->filename]]);
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('alt="Descriptive image"', false)->assertSee('Photograph caption');
        $this->putJson(route('admin.media.update', $media), ['focal_x' => 101, 'focal_y' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors(['focal_x', 'focal_y']);
    }

    public function test_cleanup_checks_both_attachments_and_inline_images_and_is_admin_only(): void
    {
        $this->signInAs();
        $media = $this->upload();
        $post = Post::factory()->create(['images' => [$media->filename]]);
        $this->delete(route('admin.media.destroy', $media))->assertSessionHasErrors('media');
        $post->update(['images' => [], 'body' => '![]('.$media->url('large').')']);
        $this->delete(route('admin.media.destroy', $media))->assertSessionHasErrors('media');
        $this->getJson('/admin/media?unused=1')->assertJsonCount(0, 'images');
        $post->delete();
        $this->getJson('/admin/media?unused=1')->assertJsonCount(1, 'images');
        $this->signInAs('editor');
        $this->delete(route('admin.media.destroy', $media))->assertForbidden();
        $this->signInAs();
        $this->delete(route('admin.media.destroy', $media))->assertRedirect(route('admin.media.index', ['unused' => 1]));
        $this->assertModelMissing($media);
        foreach (['full', 'thumb', 'medium', 'large'] as $size) {
            Storage::disk('blog-images')->assertMissing("{$size}/{$media->filename}");
        }
    }

    public function test_originals_without_database_records_are_imported_into_library(): void
    {
        $this->signInAs();
        $name = app(BlogImageService::class)->store(UploadedFile::fake()->image('orphan.png'));
        $this->getJson('/admin/media')->assertOk()->assertJsonPath('images.0.filename', $name);
        $this->assertDatabaseHas('media_images', ['filename' => $name]);
    }

    public function test_focal_point_changes_the_actual_crop_without_modifying_the_original(): void
    {
        $this->signInAs();
        $source = imagecreatetruecolor(300, 100);
        imagefilledrectangle($source, 0, 0, 149, 99, imagecolorallocate($source, 255, 0, 0));
        imagefilledrectangle($source, 150, 0, 299, 99, imagecolorallocate($source, 0, 0, 255));
        ob_start();
        imagepng($source);
        $bytes = ob_get_clean();
        imagedestroy($source);
        Storage::disk('blog-images')->put('full/focal.png', $bytes);
        $media = MediaImage::create(['filename' => 'focal.png']);
        foreach ([0 => [255, 0], 100 => [0, 255]] as $position => [$red, $blue]) {
            $this->put(route('admin.media.update', $media), ['focal_x' => $position, 'focal_y' => 50])->assertRedirect();
            $thumb = imagecreatefromstring(Storage::disk('blog-images')->get('thumb/focal.png'));
            $color = imagecolorsforindex($thumb, imagecolorat($thumb, 60, 60));
            $this->assertSame($red, $color['red']);
            $this->assertSame($blue, $color['blue']);
            $this->assertSame(120, imagesx($thumb));
            $this->assertSame(120, imagesy($thumb));
            imagedestroy($thumb);
        }
        $this->assertSame($bytes, Storage::disk('blog-images')->get('full/focal.png'));
    }

    public function test_removed_library_selection_cannot_be_saved_from_stale_session(): void
    {
        $this->signInAs();
        $media = $this->upload();
        $name = $media->filename;
        $this->delete(route('admin.media.destroy', $media))->assertRedirect();
        $this->postJson(route('admin.posts.store'), ['title' => 'Stale', 'body' => 'Body', 'status' => 'draft', 'images' => [$name]])
            ->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_inline_validation_preserves_external_and_legacy_images_but_rejects_removed_local_images(): void
    {
        $this->signInAs();
        $media = $this->upload();
        $post = Post::factory()->create(['images' => [$media->filename], 'body' => '![](/img/large/legacy.jpg)']);
        $data = ['title' => 'Inline article', 'slug' => $post->slug, 'status' => 'draft', 'images' => [$media->filename]];
        $this->put(route('admin.posts.update', $post), $data + ['body' => "![](/img/large/legacy.jpg)\n![](https://external.test/img/large/external.jpg)\nExample path: /img/large/example.jpg"])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->putJson(route('admin.posts.update', $post), $data + ['body' => '![]('.asset('img/large/removed.jpg').')'])
            ->assertUnprocessable()->assertJsonValidationErrors('images');
    }

    public function test_library_cannot_be_read_by_guests_or_non_editor_roles(): void
    {
        $this->getJson('/admin/media')->assertUnauthorized();
        $this->signInAs('author');
        $this->getJson('/admin/media')->assertForbidden();
    }
}
