<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ImageProcessingException;
use App\Http\Controllers\Controller;
use App\Models\MediaImage;
use App\Services\BlogImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PostImageController extends Controller
{
    public function store(Request $request, BlogImageService $images)
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'image', 'mimes:jpg,jpeg,png,gif', 'max:10240'],
        ]);
        $filenames = [];
        $index = 0;

        try {
            foreach ($request->file('files') as $index => $file) {
                $filenames[] = $images->store($file);
            }
        } catch (Throwable $exception) {
            foreach ($filenames as $filename) {
                $images->delete($filename, array_keys($images->sizes()));
            }
            if ($exception instanceof ImageProcessingException) {
                report($exception);
                throw ValidationException::withMessages(["files.{$index}" => $exception->getMessage()]);
            }
            throw $exception;
        }

        try {
            DB::transaction(function () use ($filenames, $request) {
                foreach ($filenames as $index => $filename) {
                    MediaImage::create(['filename' => $filename, 'original_name' => $request->file('files')[$index]->getClientOriginalName()]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($filenames as $filename) {
                $images->delete($filename, array_keys($images->sizes()));
            }
            throw $exception;
        }

        $key = 'blog_image_uploads.'.$request->user()->id;
        $request->session()->put($key, array_values(array_unique([...$request->session()->get($key, []), ...$filenames])));

        return response()->json(['images' => array_map(fn ($filename) => [
            'filename' => $filename,
            'url' => asset("img/thumb/{$filename}"),
        ], $filenames)], 201);
    }
}
