{{-- Recursive partial: included by itself for each nested level. --}}
@foreach ($children as $node)
    <li class="relative group/child">
        <a
            href="{{ $node['url'] }}"
            @if ($node['item']->open_in_new_tab) target="_blank" rel="noopener" @endif
            class="block px-3 py-2 hover:bg-gray-50 whitespace-nowrap"
        >{{ $node['item']->label }}</a>

        @if (count($node['children']))
            <ul class="hidden group-hover/child:block absolute left-full top-0 bg-white border shadow-sm min-w-[10rem]">
                @include('components.nav-children', ['children' => $node['children']])
            </ul>
        @endif
    </li>
@endforeach
