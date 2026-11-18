@extends('layouts.admin')

@section('title', $menu->name)

@section('content')
    <h1 class="text-xl font-semibold mb-4">{{ $menu->name }}</h1>

    @php
        // Same TreeBuilder used for the public nav, so admin and public render from one query.
        $tree = \App\Services\TreeBuilder::build($items);
    @endphp

    <div id="menu-tree-editor" data-save-url="{{ route('admin.menus.tree.save', $menu) }}">
        <ul data-menu-tree class="space-y-1 mb-6">
            @include('admin.menus.partials.tree-item', ['nodes' => $tree])
        </ul>
    </div>

    <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="space-y-3 max-w-md border-t pt-6">
        @csrf
        <div>
            <label class="block text-sm font-medium">Label</label>
            <input type="text" name="label" class="border rounded w-full px-3 py-2" required>
        </div>

        <div>
            <label class="block text-sm font-medium">Type</label>
            <select name="type" id="menu-item-type" class="border rounded w-full px-3 py-2">
                <option value="url">URL</option>
                <option value="post">Post</option>
                <option value="category">Category</option>
                <option value="page_blog_index">Blog index page</option>
            </select>
        </div>

        <div id="menu-item-url-field">
            <label class="block text-sm font-medium">URL</label>
            <input type="text" name="url" class="border rounded w-full px-3 py-2">
        </div>

        <div id="menu-item-linked-field" class="hidden">
            <label class="block text-sm font-medium">Linked item</label>
            <select name="linked_id" class="border rounded w-full px-3 py-2">
                <optgroup label="Posts">
                    @foreach ($posts as $post)
                        <option value="{{ $post->id }}">{{ $post->title }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="Categories">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </optgroup>
            </select>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="open_in_new_tab" value="1"> Open in new tab
        </label>

        <button type="submit" class="bg-gray-900 text-white px-3 py-2 rounded">Add item</button>
    </form>

    @vite('resources/js/menu-tree.js')
    <script type="module">
        import { initMenuTreeEditor } from '{{ Vite::asset('resources/js/menu-tree.js') }}';

        const editor = document.getElementById('menu-tree-editor');
        initMenuTreeEditor(editor, editor.dataset.saveUrl);

        const typeSelect = document.getElementById('menu-item-type');
        const urlField = document.getElementById('menu-item-url-field');
        const linkedField = document.getElementById('menu-item-linked-field');

        typeSelect.addEventListener('change', () => {
            const isUrl = typeSelect.value === 'url';
            urlField.classList.toggle('hidden', !isUrl);
            linkedField.classList.toggle('hidden', isUrl || typeSelect.value === 'page_blog_index');
        });
    </script>
@endsection
