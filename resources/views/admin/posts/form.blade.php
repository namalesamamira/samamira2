@extends('layouts.admin')

@section('title', $post->exists ? 'Edit post' : 'New post')

@section('content')
    <h1 class="text-xl font-semibold mb-4">{{ $post->exists ? 'Edit post' : 'New post' }}</h1>

    <form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="space-y-4 max-w-xl">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        @php
            $oldFilenames = collect(old('images', []))->filter(fn ($filename) => is_string($filename))->take(20)->all();
            $allowedImages = array_merge($post->images ?? [], session('blog_image_uploads.'.auth()->id(), []), \App\Models\MediaImage::whereIn('filename', $oldFilenames)->pluck('filename')->all());
            $selectedImages = collect(old('images', $post->images ?? []))
                ->filter(fn ($filename) => is_string($filename) && in_array($filename, $allowedImages, true))
                ->values()->all();
        @endphp
        <fieldset class="border rounded p-3 space-y-3 min-w-0" data-post-images data-upload-url="{{ route('admin.post-images.store') }}" data-library-url="{{ route('admin.media.index') }}">
            <legend class="text-sm font-medium px-1">Post images</legend>
            <label for="post-image-files" class="block text-sm font-medium">Choose images (JPG, PNG or GIF)</label>
            <input id="post-image-files" type="file" multiple accept="image/jpeg,image/png,image/gif" data-image-files class="max-w-full">
            <button type="button" class="border rounded px-3 py-2" data-open-library>Choose from media library</button>
            <div data-media-picker hidden class="border rounded p-3 space-y-3">
                <label for="library-query">Search media library</label>
                <input id="library-query" type="search" data-library-query class="border rounded p-2 w-full">
                <button type="button" data-library-search class="border rounded px-2 py-1">Find images</button>
                <button type="button" data-close-library class="border rounded px-2 py-1">Close media library</button>
                <div data-library-results class="grid grid-cols-2 gap-3"></div>
                <button type="button" data-library-more hidden class="border rounded px-2 py-1">More images</button>
            </div>
            <p class="text-sm text-gray-600">Up to 20 images, 10 MB each. Uploads and resizing start when selected. Drag to reorder, or use the move buttons. The first image is the main image.</p>
            <p role="status" data-image-status class="text-sm"></p>
            <p role="alert" data-image-error class="text-sm text-red-600"></p>
            <x-input-error :messages="$errors->get('images')" class="mt-1" />
            @foreach ($errors->get('images.*') as $messages)
                <x-input-error :messages="$messages" />
            @endforeach
            <ul data-image-list class="space-y-3">
                @foreach ($selectedImages as $filename)
                    <li data-filename="{{ $filename }}" class="border rounded p-2 flex gap-3 items-center">
                        <img src="{{ $post->imageUrl($filename) }}" alt="Post image {{ $loop->iteration }}" width="120" height="120" class="object-cover rounded">
                        <input type="hidden" name="images[]" value="{{ $filename }}">
                    </li>
                @endforeach
            </ul>
            <noscript>JavaScript is required to upload and reorder images.</noscript>
        </fieldset>

        <div>
            <label class="block text-sm font-medium">Title</label>
            <input type="text" name="title" value="{{ old('title', $post->title) }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('title')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium">Slug</label>
            <input type="text" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="auto-generated from title if left blank" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('slug')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium">Excerpt</label>
            <textarea name="excerpt" class="border rounded w-full px-3 py-2">{{ old('excerpt', $post->excerpt) }}</textarea>
        </div>

        @php
            $content = app(\App\Services\BlogContent::class);
            $format = $content->editor() === 'html' || $post->body_format === 'html' ? 'html' : 'markdown';
            $format = in_array(old('body_format'), ['markdown', 'html'], true) ? old('body_format') : $format;
            $body = old('body', $format === 'html' ? $content->render($post->body ?? '', $post->body_format) : $post->body);
        @endphp
        <div data-blog-editor @if ($format === 'markdown') data-markdown-editor data-preview-url="{{ route('admin.markdown.preview') }}" @else data-html-editor @endif data-body-format="{{ $format }}">
            <input type="hidden" name="body_format" value="{{ $format }}">
            <label for="{{ $format === 'html' ? 'post-html-body' : 'post-body' }}" class="block text-sm font-medium">Body ({{ $format === 'html' ? 'HTML' : 'Markdown' }})</label>
            <div role="toolbar" aria-label="{{ $format === 'html' ? 'HTML' : 'Markdown' }} formatting" class="flex flex-wrap gap-2 my-2">
                @if ($format === 'html')
                    @foreach (['bold' => 'Bold', 'italic' => 'Italic', 'underline' => 'Underline', 'heading' => 'Heading', 'paragraph' => 'Paragraph', 'link' => 'Link', 'unlink' => 'Unlink', 'insertUnorderedList' => 'List', 'insertOrderedList' => 'Numbered list', 'quote' => 'Quote', 'undo' => 'Undo', 'redo' => 'Redo'] as $action => $label)
                        <button type="button" data-html-command="{{ $action }}" class="border rounded px-2 py-1">{{ $label }}</button>
                    @endforeach
                    <button type="button" data-html-command="clearFormatting" title="Clear formatting from the entire body; keep line breaks and images" class="border rounded px-2 py-1">Clear formatting</button>
                @else
                    @foreach (['bold' => 'Bold', 'italic' => 'Italic', 'heading' => 'Heading', 'link' => 'Link', 'list' => 'List', 'quote' => 'Quote', 'code' => 'Code'] as $action => $label)
                        <button type="button" data-markdown="{{ $action }}" class="border rounded px-2 py-1">{{ $label }}</button>
                    @endforeach
                @endif
                <button type="button" data-inline-library class="border rounded px-2 py-1">Insert library image</button>
            </div>
            @if ($format === 'html')
                <div id="post-html-body" data-html-surface contenteditable="true" role="textbox" aria-multiline="true" aria-label="Body (HTML)" hidden class="prose border rounded w-full px-3 py-2 min-h-[16rem] overflow-auto">{!! $content->render($body ?? '', 'html') !!}</div>
                <p class="text-sm text-gray-600">Basic HTML formatting only. Pasted text is plain text. Upload images above, then insert them from the library.</p>
                @if ($post->exists && $post->body_format === 'markdown')
                    <p class="text-sm text-gray-600">This Markdown post is converted to HTML only when you save.</p>
                @endif
            @endif
            <textarea id="post-body" name="body" aria-label="{{ $format === 'html' ? 'HTML source (JavaScript unavailable)' : 'Body (Markdown)' }}" rows="10" maxlength="200000" class="border rounded w-full px-3 py-2 font-mono text-sm">{{ $body }}</textarea>
            <p data-word-count class="text-sm text-gray-500"></p>
            <p role="alert" data-editor-error class="text-red-600"></p>
            @if ($format === 'markdown')
                <p role="alert" data-preview-error class="text-red-600"></p>
                <details open class="border rounded p-3 mt-2">
                    <summary>Live Markdown preview</summary>
                    <div data-markdown-preview class="prose mt-3"></div>
                </details>
            @endif
            <x-input-error :messages="$errors->get('body')" class="mt-1" />
            <x-input-error :messages="$errors->get('body_format')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium">Category</label>
            <select name="category_id" class="border rounded w-full px-3 py-2">
                <option value="">None</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Author</label>
            <select name="author_id" class="border rounded w-full px-3 py-2">
                <option value="">None</option>
                @foreach ($authors as $author)
                    <option value="{{ $author->id }}" @selected(old('author_id', $post->author_id) == $author->id)>{{ $author->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Tags</label>
            <select name="tags[]" multiple class="border rounded w-full px-3 py-2">
                @foreach ($tags as $tag)
                    <option value="{{ $tag->id }}" @selected(in_array($tag->id, old('tags', $post->tags->pluck('id')->all())))>{{ $tag->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Status</label>
            <select name="status" class="border rounded w-full px-3 py-2">
                <option value="draft" @selected(old('status', $post->status) === 'draft')>Draft</option>
                <option value="published" @selected(old('status', $post->status) === 'published')>Published</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium">Published at</label>
            <input type="datetime-local" name="published_at" value="{{ old('published_at', optional($post->published_at)->format('Y-m-d\TH:i')) }}" class="border rounded w-full px-3 py-2">
        </div>

        <fieldset class="border rounded p-3 space-y-2">
            <legend class="text-sm font-medium px-1">SEO</legend>
            <div>
                <label class="block text-sm">SEO title</label>
                <input type="text" name="seo_title" value="{{ old('seo_title', $post->seo_title) }}" class="border rounded w-full px-3 py-2">
            </div>
            <div>
                <label class="block text-sm">SEO description</label>
                <input type="text" name="seo_description" value="{{ old('seo_description', $post->seo_description) }}" class="border rounded w-full px-3 py-2">
            </div>
        </fieldset>

        <button type="submit" class="bg-gray-900 text-white px-3 py-2 rounded">Save</button>
    </form>
@endsection
