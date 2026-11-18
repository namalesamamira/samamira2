{{-- Recursive partial: renders one tree level and includes itself for children. --}}
@foreach ($nodes as $node)
    <li data-id="{{ $node['item']->id }}" class="border rounded px-3 py-2 bg-white">
        <div class="flex justify-between items-center">
            <span class="cursor-move">☰ {{ $node['item']->label }}</span>
            <form method="POST" action="{{ route('admin.menus.items.destroy', [$menu, $node['item']]) }}">
                @csrf @method('DELETE')
                <button type="submit" class="text-red-600 text-sm hover:underline">Delete</button>
            </form>
        </div>

        @if (count($node['children']))
            <ul class="ml-6 mt-2 space-y-1">
                @include('admin.menus.partials.tree-item', ['nodes' => $node['children']])
            </ul>
        @else
            <ul class="ml-6 mt-2 space-y-1"></ul>
        @endif
    </li>
@endforeach
