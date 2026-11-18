<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BlogImageRebuild
{
    public function __construct(private BlogImageService $images) {}

    public function status(): ?array
    {
        return $this->locked(fn ($state) => $state);
    }

    public function start(): array
    {
        return $this->locked(function ($state) {
            if (($state['status'] ?? null) === 'running') {
                return $state;
            }
            $sizes = $this->images->sizes();
            $files = $this->images->originals();

            return $this->write([
                'id' => (string) Str::uuid(),
                'status' => count($files) ? 'running' : 'completed',
                'total' => count($files),
                'processed' => 0,
                'failed' => 0,
                'errors' => [],
                'files' => $files,
                'sizes' => $sizes,
            ]);
        });
    }

    public function step(string $id): array
    {
        return $this->locked(function ($state) use ($id) {
            abort_unless($state !== null && $state['id'] === $id, 404);
            if ($state['status'] !== 'running') {
                return $state;
            }
            $filename = $state['files'][$state['processed']];
            try {
                $this->images->resize($filename, $state['sizes']);
            } catch (Throwable $exception) {
                report($exception);
                $state['failed']++;
                $state['errors'][] = ['filename' => $filename, 'message' => $exception->getMessage()];
            }
            $state['processed']++;
            if ($state['processed'] === $state['total']) {
                $state['status'] = $state['failed'] ? 'completed_with_errors' : 'completed';
            }

            return $this->write($state);
        });
    }

    private function write(array $state): array
    {
        if (File::put(config('blog.image_rebuild_state'), json_encode($state, JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Unable to persist image resize progress.');
        }

        return $state;
    }

    private function locked(callable $callback): mixed
    {
        $path = config('blog.image_rebuild_state');
        File::ensureDirectoryExists(dirname($path));
        $handle = fopen($path.'.lock', 'c');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the image rebuild lock.');
        }
        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the image rebuild.');
            }
            $state = is_file($path) ? json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR) : null;

            return $callback($state);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
