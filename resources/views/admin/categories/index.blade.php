@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-xl font-semibold">Categories</h1>
        <a href="{{ route('admin.categories.create') }}" class="bg-gray-900 text-white px-3 py-2 rounded">New category</a>
    </div>

    @php
        // Build the indented tree once in memory for display, same approach as the public nav.
        $byParent = $categories->groupBy('parent_id');
        $render = function ($parentId, $depth) use (&$render, $byParent) {
            foreach ($byParent->get($parentId, []) as $category) {
                echo '<tr class="border-b"><td class="py-2">'
                    .str_repeat('&mdash; ', $depth).e($category->name)
                    .'</td><td class="py-2 text-right space-x-2">'
                    .'<a class="hover:underline" href="'.route('admin.categories.edit', $category).'">Edit</a>'
                    .'</td></tr>';
                $render($category->id, $depth + 1);
            }
        };
    @endphp

    <table class="w-full text-left border-collapse">
        <tbody>
            {!! ($render)(null, 0) !!}
        </tbody>
    </table>
@endsection
