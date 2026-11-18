<?php

namespace App\Services;

use Illuminate\Support\Str;

class BlogMarkdown
{
    public function render(string $body): string
    {
        return Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
