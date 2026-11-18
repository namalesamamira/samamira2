<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaImage;
use App\Services\BlogImageService;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MediaController extends Controller
{
    public function index(Request $request, MediaLibrary $library)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:200'], 'unused' => ['nullable', 'boolean']]);
        $library->importOriginals();
        $media = MediaImage::query()->when($data['q'] ?? '', function ($query, $term) {
            $query->where(function ($query) use ($term) {
                $query->where('original_name', 'like', '%'.$term.'%')->orWhere('alt', 'like', '%'.$term.'%');
            });
        })->when($request->boolean('unused'), fn ($query) => $query->whereIn('filename', $library->unusedFilenames()))
            ->latest('id')->paginate(24)->withQueryString();
        if ($request->expectsJson()) {
            return response()->json([
                'images' => $media->map(fn (MediaImage $image) => [
                    'id' => $image->id, 'filename' => $image->filename, 'url' => $image->url(),
                    'alt' => $image->alt, 'caption' => $image->caption, 'original_name' => $image->original_name,
                    'large_url' => $image->url('large'),
                ]),
                'next' => $media->nextPageUrl(),
            ]);
        }

        return view('admin.media.index', compact('media'));
    }

    public function edit(MediaImage $media)
    {
        return view('admin.media.edit', ['media' => $media, 'posts' => $media->posts()->get()]);
    }

    public function update(Request $request, MediaImage $media, BlogImageService $images)
    {
        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'focal_x' => ['required', 'integer', 'between:0,100'],
            'focal_y' => ['required', 'integer', 'between:0,100'],
        ]);
        DB::transaction(function () use ($media, $data, $images) {
            $media = MediaImage::whereKey($media->id)->lockForUpdate()->firstOrFail();
            $changed = $media->focal_x !== (int) $data['focal_x'] || $media->focal_y !== (int) $data['focal_y'];
            $media->update($data);
            if ($changed) {
                $images->resize($media->filename);
            }
        });

        return redirect()->route('admin.media.edit', $media)->with('status', 'Image metadata saved. Changed crops have been rebuilt.');
    }

    public function destroy(MediaImage $media, MediaLibrary $library)
    {
        $library->deleteUnused($media);

        return redirect()->route('admin.media.index', ['unused' => 1])->with('status', 'Unused image and configured variants deleted.');
    }
}
