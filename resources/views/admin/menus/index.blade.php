@extends('layouts.admin')

@section('title', 'Menus')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Menus</h1>
        <a href="{{ route('admin.menus.create') }}" class="bg-gray-900 text-white px-3 py-2 rounded">New menu</a>
    </div>

    <ul class="space-y-2">
        @foreach ($menus as $menu)
            <li><a href="{{ route('admin.menus.edit', $menu) }}" class="hover:underline">{{ $menu->name }}</a></li>
        @endforeach
    </ul>
@endsection
