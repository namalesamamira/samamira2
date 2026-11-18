@extends('layouts.admin')

@section('title', 'New menu')

@section('content')
    <h1 class="text-xl font-semibold mb-4">New menu</h1>

    <form method="POST" action="{{ route('admin.menus.store') }}" class="space-y-4 max-w-xl">
        @csrf

        <div>
            <label class="block text-sm font-medium">Name</label>
            <input type="text" name="name" value="{{ old('name') }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium">Handle</label>
            <input type="text" name="handle" value="{{ old('handle') }}" class="border rounded w-full px-3 py-2">
            <x-input-error :messages="$errors->get('handle')" class="mt-1" />
        </div>

        <div>
            <button type="submit" class="bg-gray-900 text-white px-3 py-2 rounded">Create menu</button>
        </div>
    </form>
@endsection
