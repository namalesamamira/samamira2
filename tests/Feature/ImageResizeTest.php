<?php

namespace Tests\Feature;

use App\Exceptions\ImageProcessingException;
use App\Services\BlogImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BlogTestCase;

class ImageResizeTest extends BlogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('blog-images');
        config(['blog.image_rebuild_state' => Storage::disk('blog-images')->path('resize-state.json')]);
    }

    public function test_only_admins_can_open_or_start_a_resize_job(): void
    {
        $this->get(route('admin.images.resize.index'))->assertRedirect(route('login'));
        $this->signInAs('editor');
        $this->get(route('admin.images.resize.index'))->assertForbidden();
        $this->postJson(route('admin.images.resize.start'))->assertForbidden();
        $this->signInAs();
        $this->get(route('admin.images.resize.index'))->assertOk()->assertSee('Resize blog images');
    }

    public function test_resize_has_resumable_progress_and_replaces_variants_with_new_dimensions(): void
    {
        $this->signInAs();
        $service = app(BlogImageService::class);
        $first = $service->store(UploadedFile::fake()->image('first.jpg', 600, 300));
        $second = $service->store(UploadedFile::fake()->image('second.png', 600, 300));
        $disk = Storage::disk('blog-images');
        $original = $disk->get("full/{$first}");
        config(['blog.image_sizes' => ['thumb' => [24, 24], 'medium' => [40, 30], 'large' => [80, 60], 'extra' => [16, 8]]]);
        $job = $this->postJson(route('admin.images.resize.start'))->assertOk()
            ->assertJsonPath('job.total', 2)->assertJsonPath('job.processed', 0)->json('job.id');
        $this->postJson(route('admin.images.resize.start'))->assertOk()->assertJsonPath('job.id', $job);
        $this->postJson(route('admin.images.resize.step', $job))->assertOk()
            ->assertJsonPath('job.processed', 1)->assertJsonPath('job.status', 'running');
        $this->getJson(route('admin.images.resize.status'))->assertOk()->assertJsonPath('job.processed', 1)
            ->assertJsonMissingPath('job.files')->assertJsonMissingPath('job.sizes');
        $this->postJson(route('admin.images.resize.step', $job))->assertOk()
            ->assertJsonPath('job.processed', 2)->assertJsonPath('job.status', 'completed');
        foreach ([$first, $second] as $filename) {
            $this->assertSame([24, 24], array_slice(getimagesize($disk->path("thumb/{$filename}")), 0, 2));
            $this->assertSame([16, 8], array_slice(getimagesize($disk->path("extra/{$filename}")), 0, 2));
        }
        $this->assertSame($original, $disk->get("full/{$first}"));
        $this->postJson(route('admin.images.resize.step', $job))->assertJsonPath('job.processed', 2);
    }

    public function test_resize_reports_bad_originals_and_continues_without_hiding_failure(): void
    {
        $this->signInAs();
        $disk = Storage::disk('blog-images');
        $disk->put('full/broken.jpg', 'corrupted image');
        $valid = UploadedFile::fake()->image('valid.png');
        $disk->put('full/valid.png', file_get_contents($valid->getRealPath()));
        $job = $this->postJson(route('admin.images.resize.start'))->assertOk()->json('job.id');
        $this->postJson(route('admin.images.resize.step', $job))->assertOk()
            ->assertJsonPath('job.failed', 1)->assertJsonPath('job.errors.0.filename', 'broken.jpg');
        $this->postJson(route('admin.images.resize.step', $job))->assertOk()
            ->assertJsonPath('job.status', 'completed_with_errors')->assertJsonPath('job.processed', 2);
        $disk->assertExists('large/valid.png');
        $this->assertSame('corrupted image', $disk->get('full/broken.jpg'));
    }

    public function test_empty_resize_finishes_and_unknown_job_ids_are_rejected(): void
    {
        $this->signInAs();
        $this->getJson(route('admin.images.resize.status'))->assertExactJson(['job' => null]);
        $this->postJson(route('admin.images.resize.start'))->assertJsonPath('job.status', 'completed')->assertJsonPath('job.total', 0);
        $this->postJson(route('admin.images.resize.step', '11111111-1111-4111-8111-111111111111'))->assertNotFound();
    }

    public static function invalidSizes(): array
    {
        $defaults = ['thumb' => [120, 120], 'medium' => [420, 240], 'large' => [1100, 720]];

        return [
            ['not JSON'], [$defaults + ['../unsafe' => [10, 10]]], [$defaults + ['full' => [10, 10]]],
            [array_replace($defaults, ['thumb' => [0, 10]])],
            [array_replace($defaults, ['large' => [5000, 5000]])], [['only' => [10, 10]]],
        ];
    }

    #[DataProvider('invalidSizes')]
    public function test_invalid_size_configuration_cannot_delete_or_overwrite_originals(mixed $sizes): void
    {
        $disk = Storage::disk('blog-images');
        $disk->put('full/preserved.jpg', 'original bytes');
        config(['blog.image_sizes' => $sizes]);
        try {
            app(BlogImageService::class)->sizes();
            $this->fail('Invalid image sizes must be rejected.');
        } catch (ImageProcessingException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }
        $this->assertSame('original bytes', $disk->get('full/preserved.jpg'));
    }
}
