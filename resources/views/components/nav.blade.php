{{-- CSS-only dropdown: children are hidden by default, shown on :hover/:focus-within via Tailwind group utilities. --}}
<nav>
    <ul class="flex gap-6">
        @foreach ($tree as $node)
            <li class="relative group">
                <a
                    href="{{ $node['url'] }}"
                    @if ($node['item']->open_in_new_tab) target="_blank" rel="noopener" @endif
                    class="hover:underline"
                >{{ $node['item']->label }}</a>

                @if (count($node['children']))
                    <ul class="hidden group-hover:block group-focus-within:block absolute left-0 top-full bg-white border shadow-sm min-w-[10rem]">
                        @include('components.nav-children', ['children' => $node['children']])
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
