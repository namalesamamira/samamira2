<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BlogContent;
use Illuminate\Http\Request;

class MarkdownPreviewController extends Controller
{
    public function __invoke(Request $request, BlogContent $content)
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:200000'],
            'body_format' => ['sometimes', 'required', 'in:markdown,html'],
        ]);

        return response()->json(['html' => $content->render($data['body'] ?? '', $data['body_format'] ?? 'markdown')]);
    }
}
