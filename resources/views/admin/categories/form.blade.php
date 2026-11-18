@extends('layouts.admin')

@section('title', $category->exists ? 'Edit category' : 'New category')

@section('content')
    <h1 class="text-xl font-semibold mb-4">{{ $category->exists ? 'Edit category' : 'New category' }}</h1>

    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="space-y-4 max-w-xl">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div>
            <label class="block text-sm font-medium">Name</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium">Slug</label>
            <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('slug')" class="mt-1" />
        </div>

        <div>
            {{-- $categories here already excludes self + descendants (passed in by the controller). --}}
            <label class="block text-sm font-medium">Parent</label>
            <select name="parent_id" class="border rounded w-full px-3 py-2">
                <option value="">None (root)</option>
                @foreach ($categories as $option)
                    <option value="{{ $option->id }}" @selected(old('parent_id', $category->parent_id) == $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('parent_id')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium">Sort order</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="border rounded w-full px-3 py-2">
        </div>

        <button type="submit" class="bg-gray-900 text-white px-3 py-2 rounded">Save</button>
    </form>
@endsection
