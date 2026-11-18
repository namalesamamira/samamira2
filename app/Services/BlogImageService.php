<?php

namespace App\Services;

use App\Exceptions\ImageProcessingException;
use App\Models\MediaImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

class BlogImageService
{
    public function sizes(): array
    {
        $sizes = config('blog.image_sizes');
        if (is_string($sizes)) {
            try {
                $sizes = json_decode($sizes, true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new ImageProcessingException('BLOG_IMAGE_SIZES must be a JSON object of named [width, height] pairs.', previous: $exception);
            }
        }

        if (! is_array($sizes) || count($sizes) > 20 || array_diff(['thumb', 'medium', 'large'], array_keys($sizes))) {
            throw new ImageProcessingException('BLOG_IMAGE_SIZES must include thumb, medium and large, with at most 20 sizes.');
        }

        foreach ($sizes as $name => $dimensions) {
            if (! is_string($name) || ! preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $name) || $name === 'full'
                || ! is_array($dimensions) || ! array_is_list($dimensions) || count($dimensions) !== 2
                || ! is_int($dimensions[0]) || ! is_int($dimensions[1])
                || min($dimensions) < 1 || max($dimensions) > 4096) {
                throw new ImageProcessingException('Image size names must be safe folder names (not full), with integer dimensions from 1 to 4096.');
            }
        }

        return $sizes;
    }

    public function store(UploadedFile $file): string
    {
        $sizes = $this->sizes();
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            default => throw new ImageProcessingException('Only JPG, PNG and GIF images are supported.'),
        };
        $filename = Str::uuid().'.'.$extension;
        $disk = Storage::disk('blog-images');

        try {
            $disk->putFileAs('full', $file, $filename);
            $this->resize($filename, $sizes);
        } catch (Throwable $exception) {
            $this->delete($filename, array_keys($sizes));
            throw $exception;
        }

        return $filename;
    }

    public function delete(string $filename, array $sizes): void
    {
        Storage::disk('blog-images')->delete(array_map(fn ($size) => "{$size}/{$filename}", ['full', ...$sizes]));
    }

    public function originals(): array
    {
        $files = array_filter(Storage::disk('blog-images')->files('full'), fn ($path) => $this->validFilename(basename($path)));
        $names = array_map('basename', $files);
        sort($names);

        return $names;
    }

    public function validFilename(string $filename): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|gif)$/Di', $filename);
    }

    public function resize(string $filename, ?array $sizes = null): void
    {
        if (! $this->validFilename($filename)) {
            throw new ImageProcessingException('Invalid image filename.');
        }
        $sizes ??= $this->sizes();
        $media = MediaImage::where('filename', $filename)->first();
        $disk = Storage::disk('blog-images');
        $bytes = $disk->get("full/{$filename}");
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
            throw new ImageProcessingException("Cannot decode {$filename} as a JPG, PNG or GIF image.");
        }
        if ($info[0] * $info[1] > 20000000) {
            throw new ImageProcessingException('Images may contain at most 20 million pixels.');
        }
        $memoryLimit = ini_parse_quantity(ini_get('memory_limit'));
        $largestCanvas = max(array_map(fn ($dimensions) => $dimensions[0] * $dimensions[1], $sizes));
        $estimatedMemory = memory_get_usage(true) + ($info[0] * $info[1] + $largestCanvas) * 8 + strlen($bytes) * 2 + 16777216;
        if ($memoryLimit > 0 && $estimatedMemory > $memoryLimit) {
            throw new ImageProcessingException('This image is too large for the PHP memory limit. Upload a smaller image or increase memory_limit.');
        }
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            throw new ImageProcessingException("Cannot decode {$filename}.");
        }

        try {
            foreach ($sizes as $size => [$width, $height]) {
                $canvas = imagecreatetruecolor($width, $height);
                $temporary = null;
                try {
                    imagealphablending($canvas, false);
                    imagesavealpha($canvas, true);
                    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                    imagefill($canvas, 0, 0, $transparent);
                    $scale = max($width / $info[0], $height / $info[1]);
                    $cropWidth = max(1, (int) round($width / $scale));
                    $cropHeight = max(1, (int) round($height / $scale));
                    $left = (int) max(0, min($info[0] - $cropWidth, $info[0] * ($media->focal_x ?? 50) / 100 - $cropWidth / 2));
                    $top = (int) max(0, min($info[1] - $cropHeight, $info[1] * ($media->focal_y ?? 50) / 100 - $cropHeight / 2));
                    imagecopyresampled($canvas, $source, 0, 0, $left, $top,
                        $width, $height, $cropWidth, $cropHeight);
                    if ($info[2] === IMAGETYPE_GIF) {
                        imagecolortransparent($canvas, $transparent);
                    }

                    $target = $disk->path("{$size}/{$filename}");
                    File::ensureDirectoryExists(dirname($target));
                    $temporary = tempnam(dirname($target), '.resize-');
                    if ($temporary === false) {
                        throw new ImageProcessingException('Unable to create a temporary image file.');
                    }
                    $written = match ($info[2]) {
                        IMAGETYPE_JPEG => imagejpeg($canvas, $temporary, 90),
                        IMAGETYPE_PNG => imagepng($canvas, $temporary, 6),
                        IMAGETYPE_GIF => imagegif($canvas, $temporary),
                    };
                    if (! $written || ! chmod($temporary, 0644) || ! rename($temporary, $target)) {
                        throw new ImageProcessingException("Unable to write the {$size} image.");
                    }
                } finally {
                    imagedestroy($canvas);
                    if ($temporary !== null && is_file($temporary)) {
                        unlink($temporary);
                    }
                }
            }
        } finally {
            imagedestroy($source);
        }
    }
}
