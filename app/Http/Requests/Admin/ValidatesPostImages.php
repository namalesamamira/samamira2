<?php

namespace App\Http\Requests\Admin;

use App\Models\MediaImage;
use App\Models\Post;
use Illuminate\Validation\Rule;

trait ValidatesPostImages
{
    protected function imageRules(?Post $post = null): array
    {
        $submitted = collect($this->input('images', []))->filter(fn ($value) => is_string($value))->take(20)->all();
        $allowed = [...($post->images ?? []), ...MediaImage::whereIn('filename', $submitted)->pluck('filename')->all(),
            ...$this->session()->get('blog_image_uploads.'.$this->user()->id, [])];

        return [
            'images' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'images.*' => ['required', 'string', 'max:2048', 'distinct', Rule::in($allowed)],
        ];
    }
}
